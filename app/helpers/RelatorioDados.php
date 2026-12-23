<?php

/**
 * Números e listas de um período, sempre a partir dos registros reais.
 * "Sem registro" é null e nunca se confunde com zero.
 */
class RelatorioDados
{
    /** @param int[] $nucleoIds */
    public static function calcular(PDO $db, array $nucleoIds, string $inicio, string $fim, bool $detalhar = true): array
    {
        $ate = min($fim, date('Y-m-d'));
        $dados = ['nucleos' => []];

        if ($nucleoIds) {
            [$w, $p] = Escopo::whereIn($nucleoIds, 'n.id');
            $stmt = $db->prepare("SELECT n.id, n.nome, n.municipio, n.estado FROM nucleos n WHERE $w ORDER BY n.nome");
            $stmt->execute($p);
            foreach ($stmt->fetchAll() as $n) {
                $dados['nucleos'][] = self::nucleo($db, $n, $inicio, $fim, $ate, $detalhar);
            }
        }

        $ns   = $dados['nucleos'];
        $soma = fn(string $k) => array_sum(array_column($ns, $k));
        $dados['total'] = [];
        foreach (['inscritos', 'participantes', 'previstas', 'realizadas', 'justificadas', 'canceladas', 'sem_registro', 'fotos', 'atividades', 'horas', 'presencas', 'marcacoes', 'extras'] as $k) {
            $dados['total'][$k] = $soma($k);
        }
        $dados['total']['lacunas'] = array_merge(...array_column($ns, 'lacunas'));
        $dados['total']['frequencia'] = $dados['total']['marcacoes']
            ? round($dados['total']['presencas'] / $dados['total']['marcacoes'] * 100) : null;

        // Meta mensal/semanal usa só o tempo já decorrido, para não cobrar o futuro.
        $dias = max(1, (strtotime($ate) - strtotime($inicio)) / 86400 + 1);
        $dados['semanas'] = max(1, $dias / 7);
        $completo = $ate === $fim;
        $dados['meses'] = $completo ? max(1, self::meses($inicio, $fim)) : max(1, ceil($dias / 31));
        return $dados;
    }

    public static function meses(string $inicio, string $fim): int
    {
        $a = new DateTime($inicio);
        $b = new DateTime($fim);
        return ((int) $b->format('Y') - (int) $a->format('Y')) * 12 + (int) $b->format('n') - (int) $a->format('n') + 1;
    }

    private static function nucleo(PDO $db, array $n, string $inicio, string $fim, string $ate, bool $detalhar): array
    {
        $id = (int) $n['id'];

        // Aulas do cronograma + chamadas/atividades de aulas fora dele.
        $stmt = $db->prepare("
            SELECT ap.id, ap.data, ap.horario_inicio, ap.horario_fim, ap.status, ap.lancamento_historico AS historico,
                   ap.professor_id, u.nome AS professor, ap.chamada_id, ap.motivo_cancelamento,
                   (SELECT ja.motivo FROM justificativas_ausencia ja WHERE ja.aula_prevista_id = ap.id ORDER BY ja.id DESC LIMIT 1) AS justificativa,
                   (SELECT c.registrado_retroativamente FROM chamadas c WHERE c.id = ap.chamada_id) AS retro
            FROM aulas_previstas ap JOIN usuarios u ON u.id = ap.professor_id
            WHERE ap.nucleo_id = ? AND ap.data BETWEEN ? AND ?
        ");
        $stmt->execute([$id, $inicio, $ate]);
        $aulas = $stmt->fetchAll();

        $stmt = $db->prepare("
            SELECT NULL AS id, c.data_aula AS data, NULL AS horario_inicio, NULL AS horario_fim, 'extra' AS status, 0 AS historico,
                   c.professor_id, u.nome AS professor, c.id AS chamada_id, NULL AS motivo_cancelamento, NULL AS justificativa,
                   c.registrado_retroativamente AS retro
            FROM chamadas c JOIN usuarios u ON u.id = c.professor_id
            WHERE c.nucleo_id = ? AND c.data_aula BETWEEN ? AND ?
              AND NOT EXISTS (SELECT 1 FROM aulas_previstas o WHERE o.chamada_id = c.id)
        ");
        $stmt->execute([$id, $inicio, $ate]);
        $aulas = array_merge($aulas, $stmt->fetchAll());
        usort($aulas, fn($a, $b) => [$a['data'], $a['horario_inicio']] <=> [$b['data'], $b['horario_inicio']]);

        $stmt = $db->prepare("
            SELECT c.id, SUM(cp.presente) AS presentes, COUNT(cp.id) AS total
            FROM chamadas c JOIN chamada_presencas cp ON cp.chamada_id = c.id
            WHERE c.nucleo_id = ? AND c.data_aula BETWEEN ? AND ? GROUP BY c.id
        ");
        $stmt->execute([$id, $inicio, $ate]);
        $presencas = array_column($stmt->fetchAll(), null, 'id');

        $stmt = $db->prepare("
            SELECT a.id, a.data, a.horario, a.descricao, a.observacoes, a.aula_prevista_id, a.chamada_id, a.professor_id,
                   a.registrado_retroativamente AS retro, a.fonte_historico, u.nome AS professor,
                   (SELECT COUNT(*) FROM atividade_evidencias e WHERE e.atividade_id = a.id AND e.tipo = 'foto') AS fotos
            FROM atividades a JOIN usuarios u ON u.id = a.professor_id
            WHERE a.nucleo_id = ? AND a.data BETWEEN ? AND ? AND a.status = 'concluida'
            ORDER BY a.data, a.horario, a.id
        ");
        $stmt->execute([$id, $inicio, $ate]);
        $atividades = $stmt->fetchAll();

        $stmt = $db->prepare("
            SELECT professor_id, DATE(criado_em) AS dia, MIN(TIME(criado_em)) AS hora, MAX(status = 'dentro_raio') AS no_local
            FROM checkins WHERE nucleo_id = ? AND criado_em BETWEEN ? AND ? GROUP BY professor_id, DATE(criado_em)
        ");
        $stmt->execute([$id, "$inicio 00:00:00", "$ate 23:59:59"]);
        $checkins = [];
        foreach ($stmt->fetchAll() as $c) $checkins[$c['professor_id'] . $c['dia']] = $c;

        // Inscritos do período: quem estava na lista de alguma chamada ou já era
        // aluno ativo no fim do período.
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM alunos a WHERE a.nucleo_id = ? AND (
                (a.status = 'ativo' AND a.criado_em <= ?)
                OR EXISTS (SELECT 1 FROM chamada_presencas cp JOIN chamadas c ON c.id = cp.chamada_id
                           WHERE cp.aluno_id = a.id AND c.nucleo_id = a.nucleo_id AND c.data_aula BETWEEN ? AND ?))
        ");
        $stmt->execute([$id, "$ate 23:59:59", $inicio, $ate]);
        $inscritos = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT cp.aluno_id) FROM chamada_presencas cp JOIN chamadas c ON c.id = cp.chamada_id
            WHERE cp.presente = 1 AND c.nucleo_id = ? AND c.data_aula BETWEEN ? AND ?
        ");
        $stmt->execute([$id, $inicio, $ate]);
        $participantes = (int) $stmt->fetchColumn();

        $cont = ['realizada' => 0, 'justificada' => 0, 'cancelada' => 0, 'prevista' => 0, 'justificativa_pendente' => 0, 'extra' => 0];
        $horas = 0;
        $agora = date('Y-m-d H:i:s');
        $lista = [];
        $profs = [];
        foreach ($aulas as $a) {
            if ($a['status'] === 'prevista' && "{$a['data']} {$a['horario_fim']}" > $agora) continue; // ainda não terminou
            // Justificada por falta de internet e depois lançada: a aula aconteceu.
            if ($a['status'] === 'justificada' && $a['chamada_id']) $a['status'] = 'realizada';
            $cont[$a['status']]++;
            $feita = in_array($a['status'], ['realizada', 'extra'], true) || $a['chamada_id'];
            if ($feita && $a['horario_inicio']) $horas += (strtotime($a['horario_fim']) - strtotime($a['horario_inicio'])) / 3600;
            $profs[$a['professor']] = true;

            $fotos = 0;
            foreach ($atividades as $at) {
                $mesma = $a['id'] && $at['aula_prevista_id'] == $a['id']
                    || $a['chamada_id'] && $at['chamada_id'] == $a['chamada_id']
                    || !$at['aula_prevista_id'] && !$at['chamada_id'] && $at['data'] === $a['data'] && $at['professor_id'] == $a['professor_id'];
                if ($mesma) $fotos += $at['fotos'];
            }
            $ck = $checkins[$a['professor_id'] . $a['data']] ?? null;
            $pr = $a['chamada_id'] ? ($presencas[$a['chamada_id']] ?? null) : null;
            $lista[] = [
                'data' => $a['data'], 'inicio' => $a['horario_inicio'], 'fim' => $a['horario_fim'], 'professor' => $a['professor'],
                'status' => $a['status'], 'motivo' => $a['justificativa'] ?? $a['motivo_cancelamento'],
                'presentes' => $pr ? (int) $pr['presentes'] : null, 'lista' => $pr ? (int) $pr['total'] : null,
                'fotos' => $fotos, 'posterior' => (bool) ($a['historico'] || $a['retro']), 'feita' => (bool) $feita,
                'checkin' => $ck ? substr($ck['hora'], 0, 5) . ($ck['no_local'] ? '' : ' (fora do local)') : null,
            ];
        }

        $totalPres = array_sum(array_column($presencas, 'presentes'));
        $totalMarc = array_sum(array_column($presencas, 'total'));
        $historico = (bool) array_filter($aulas, fn($a) => $a['historico']);

        // Lacunas só antes do primeiro dia de uso do sistema no núcleo: dali em
        // diante o cronograma diário já mostra a aula sem registro.
        $stmt = $db->prepare("SELECT MIN(data) FROM aulas_previstas WHERE nucleo_id = ? AND lancamento_historico = 0");
        $stmt->execute([$id]);
        $uso       = $stmt->fetchColumn();
        $ateLacuna = $uso ? min($ate, date('Y-m-d', strtotime("$uso -1 day"))) : $ate;

        $r = [
            'id' => $id, 'nome' => $n['nome'], 'municipio' => $n['municipio'], 'estado' => $n['estado'],
            'professores'   => array_keys($profs),
            'inscritos'     => $inscritos,
            'participantes' => $participantes,
            'chamadas'      => count($presencas),
            'presencas'     => (int) $totalPres,
            'marcacoes'     => (int) $totalMarc,
            'frequencia'    => $totalMarc ? round($totalPres / $totalMarc * 100) : null,
            'media_aula'    => $presencas ? round($totalPres / count($presencas), 1) : null,
            // Previstas = tudo que estava no cronograma e não foi cancelado, inclusive o já realizado.
            'previstas'     => $cont['realizada'] + $cont['justificada'] + $cont['prevista'] + $cont['justificativa_pendente'],
            'realizadas'    => count(array_filter($lista, fn($a) => $a['feita'])),
            'extras'        => $cont['extra'],
            'justificadas'  => $cont['justificada'],
            'canceladas'    => $cont['cancelada'],
            'sem_registro'  => $cont['prevista'] + $cont['justificativa_pendente'],
            'aulas_registradas' => count($lista),
            'horas'         => round($horas, 1),
            'atividades'    => count($atividades),
            'fotos'         => array_sum(array_column($atividades, 'fotos')),
            'historico'     => $historico,
            'lacunas'       => $ateLacuna >= $inicio ? self::lacunas($db, $id, $inicio, $ateLacuna) : [],
        ];
        if ($detalhar) {
            $r['aulas'] = $lista;
            $r['lista_atividades'] = array_map(fn($a) => array_intersect_key($a, array_flip(['data', 'professor', 'descricao', 'observacoes', 'fotos', 'retro', 'fonte_historico'])), $atividades);
        }
        return $r;
    }

    /** "9 de 10 + 1 extra": aula fora do cronograma não encobre aula que faltou. */
    public static function aulas(array $n): string
    {
        return ($n['realizadas'] - $n['extras']) . " de {$n['previstas']}" . ($n['extras'] ? " + {$n['extras']} extra" . ($n['extras'] > 1 ? 's' : '') : '');
    }

    /**
     * Dias em que a grade atual prevê aula e não há nenhum registro. Serve só
     * para períodos lançados depois, quando o cronograma diário não existia.
     */
    public static function lacunas(PDO $db, int $nucleoId, string $inicio, string $ate): array
    {
        $stmt = $db->prepare("SELECT professor_id, dia_semana, horario_inicio, horario_fim FROM grade_horarios WHERE nucleo_id = ? AND status = 'ativo' ORDER BY horario_inicio");
        $stmt->execute([$nucleoId]);
        $porDia = [];
        foreach ($stmt->fetchAll() as $g) $porDia[(int) $g['dia_semana']][] = $g;
        if (!$porDia) return [];

        $stmt = $db->prepare("SELECT data, horario_inicio FROM aulas_previstas WHERE nucleo_id = ? AND data BETWEEN ? AND ?");
        $stmt->execute([$nucleoId, $inicio, $ate]);
        $tem = [];
        foreach ($stmt->fetchAll() as $a) $tem[$a['data'] . $a['horario_inicio']] = true;

        $lacunas = [];
        for ($d = new DateTime($inicio); $d->format('Y-m-d') <= $ate; $d->modify('+1 day')) {
            foreach ($porDia[(int) $d->format('w')] ?? [] as $g) {
                if ("{$d->format('Y-m-d')} {$g['horario_fim']}" > date('Y-m-d H:i:s')) continue;
                if (!isset($tem[$d->format('Y-m-d') . $g['horario_inicio']])) {
                    $lacunas[] = ['data' => $d->format('Y-m-d')] + $g;
                }
            }
        }
        return $lacunas;
    }
}
