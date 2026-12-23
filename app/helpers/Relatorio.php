<?php

require_once __DIR__ . '/Texto.php';

/**
 * Relatórios periódicos (mensal do núcleo, bimestral da coordenação, Execução
 * do Objeto...). O modelo de cada projeto define seções, período, prazo e
 * exigências; o sistema preenche os dados e a pessoa completa textos e fotos.
 *
 * Enquanto é rascunho, o relatório acompanha os registros. No envio, seções,
 * metas e dados são congelados: mudar o modelo ou corrigir um registro depois
 * não altera o que já foi entregue.
 */
class Relatorio
{
    public const PERIODICIDADES = [
        'mensal' => ['Mensal', 1], 'bimestral' => ['Bimestral', 2], 'trimestral' => ['Trimestral', 3],
        'semestral' => ['Semestral', 6], 'anual' => ['Anual', 12], 'unico' => ['Período único', 0],
    ];

    /** tipo => [rótulo, ajuda, aceita texto?, aceita foto?, só consolidado?] */
    public const SECOES = [
        'identificacao' => ['Identificação', 'Projeto, termo, núcleo, período e responsáveis', false, false, false],
        'metas'         => ['Metas', 'Previsto contra alcançado, com justificativa quando não atingir', false, false, false],
        'nucleos'       => ['Quadro dos núcleos', 'Comparativo e situação dos relatórios de cada núcleo', false, false, true],
        'aulas'         => ['Aulas', 'Aulas do período com presença, check-in e fotos', false, false, false],
        'frequencia'    => ['Frequência', 'Inscritos, participantes e média de presença', false, false, false],
        'atividades'    => ['Atividades por semana', 'O que foi registrado em cada aula', false, false, false],
        'fotos'         => ['Fotos', 'Escolhidas entre as fotos já registradas nas aulas', false, true, false],
        'reuniao'       => ['Reunião de planejamento', 'Data, texto e fotos enviados no relatório', true, true, false],
        'texto'         => ['Texto livre', 'Campo para a pessoa escrever', true, false, false],
        'assinaturas'   => ['Envio e aprovação', 'Quem enviou e quem aprovou, com data e hora', false, false, false],
    ];

    public const STATUS = [
        'rascunho'  => ['Rascunho', 'badge-cinza'],
        'enviado'   => ['Aguardando aprovação', 'badge-azul'],
        'devolvido' => ['Devolvido', 'badge-amarelo'],
        'aprovado'  => ['Aprovado', 'badge-verde'],
    ];

    public const STATUS_AULA = [
        'realizada' => 'Realizada', 'extra' => 'Realizada (fora do cronograma)', 'justificada' => 'Não realizada (justificada)',
        'cancelada' => 'Cancelada', 'prevista' => 'Sem registro', 'justificativa_pendente' => 'Sem registro',
    ];

    /** Pontos de partida, todos editáveis depois. */
    public static function padroes(): array
    {
        $s = fn($tipo, $titulo = null, $obrig = true, $fotos = 0, $instr = '') => [
            'id' => bin2hex(random_bytes(4)), 'tipo' => $tipo, 'titulo' => $titulo ?? self::SECOES[$tipo][0],
            'obrigatorio' => $obrig, 'min_fotos' => $fotos, 'instrucao' => $instr,
        ];
        return [
            'mensal' => ['nome' => 'Relatório mensal do núcleo', 'tipo' => 'nucleo', 'periodicidade' => 'mensal', 'prazo_dias' => 5, 'secoes' => [
                $s('identificacao'), $s('metas', null, false), $s('aulas'), $s('frequencia'), $s('atividades'),
                $s('fotos', 'Fotos das atividades', true, 4),
                $s('reuniao', null, false),
                $s('texto', 'Avaliação do mês', true, 0, 'Resultados percebidos, dificuldades e o que será ajustado.'),
                $s('assinaturas'),
            ]],
            'bimestral' => ['nome' => 'Relatório bimestral da coordenação', 'tipo' => 'consolidado', 'periodicidade' => 'bimestral', 'prazo_dias' => 15, 'secoes' => [
                $s('identificacao'), $s('metas'), $s('nucleos'), $s('frequencia'), $s('fotos', 'Fotos dos núcleos', false),
                $s('texto', 'Análise da coordenação', true, 0, 'Andamento geral, núcleos com dificuldade e providências.'),
                $s('assinaturas'),
            ]],
            'objeto' => ['nome' => 'Relatório de Execução do Objeto', 'tipo' => 'consolidado', 'periodicidade' => 'anual', 'prazo_dias' => 30, 'secoes' => [
                $s('identificacao'),
                $s('texto', 'Ações desenvolvidas', true, 0, 'Descreva as ações executadas para cumprir o objeto.'),
                $s('metas', 'Metas previstas e alcançadas', true), $s('nucleos'), $s('frequencia'),
                $s('texto', 'Impacto e benefícios alcançados', true), $s('fotos', 'Comprovação fotográfica', true, 4),
                $s('assinaturas'),
            ]],
        ];
    }

    // ── Modelos e períodos ──────────────────────────────────────────────────

    public static function modelos(array $projetoIds, ?string $tipo = null): array
    {
        [$w, $p] = Escopo::whereIn($projetoIds, 'm.projeto_id');
        if ($tipo) { $w .= ' AND m.tipo = ?'; $p[] = $tipo; }
        $stmt = Database::getInstance()->prepare("
            SELECT m.*, pr.nome AS projeto_nome FROM relatorio_modelos m JOIN projetos pr ON pr.id = m.projeto_id
            WHERE $w AND m.status = 'ativo' AND pr.status = 'ativo' ORDER BY pr.nome, m.tipo, m.id
        ");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Períodos já iniciados, do mais recente para o mais antigo: inicio, fim, limite, rotulo. */
    public static function periodos(array $m): array
    {
        $hoje  = date('Y-m-d');
        $passo = self::PERIODICIDADES[$m['periodicidade']][1];
        $ini   = new DateTime($m['primeiro_periodo']);
        $lista = [];
        for ($i = 0; $i < 240 && $ini->format('Y-m-d') <= $hoje; $i++) {
            if ($m['fim_periodo'] && $ini->format('Y-m-d') > $m['fim_periodo']) break;
            if ($passo) {
                // Meses inteiros: o primeiro período pode começar no meio do mês.
                $prox = (clone $ini)->modify('first day of this month')->modify("+$passo months");
                $fim  = (clone $prox)->modify('-1 day')->format('Y-m-d');
                if ($m['fim_periodo']) $fim = min($fim, $m['fim_periodo']);
            } else {
                $fim = $m['fim_periodo'] ?: $hoje;
            }
            $inicio  = $ini->format('Y-m-d');
            $lista[] = [
                'inicio' => $inicio, 'fim' => $fim, 'rotulo' => self::rotulo($inicio, $fim),
                'limite' => date('Y-m-d', strtotime("$fim +{$m['prazo_dias']} days")),
            ];
            if (!$passo) break;
            $ini = $prox;
        }
        return array_reverse($lista);
    }

    public static function rotulo(string $inicio, string $fim): string
    {
        $mes = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        [$a, $b] = [strtotime($inicio), strtotime($fim)];
        if (date('Y-m', $a) === date('Y-m', $b)) return $mes[date('n', $a)] . ' de ' . date('Y', $a);
        if (date('Y', $a) === date('Y', $b)) return $mes[date('n', $a)] . ' a ' . $mes[date('n', $b)] . ' de ' . date('Y', $b);
        return $mes[date('n', $a)] . ' de ' . date('Y', $a) . ' a ' . $mes[date('n', $b)] . ' de ' . date('Y', $b);
    }

    /** Situação para o painel: [rótulo, classe, chave]. */
    public static function situacao(?array $rel, array $periodo): array
    {
        $st = $rel['status'] ?? null;
        if ($st === 'aprovado') return ['Aprovado', 'badge-verde', 'em_dia'];
        if ($st === 'enviado')  return ['Aguardando aprovação', 'badge-azul', 'analise'];
        $hoje = date('Y-m-d');
        if ($hoje > $periodo['limite']) return [$st === 'devolvido' ? 'Devolvido, atrasado' : 'Atrasado', 'badge-vermelho', 'atrasado'];
        if ($st === 'devolvido') return ['Devolvido', 'badge-amarelo', 'pendente'];
        if ($hoje > $periodo['fim']) return ['Pendente', 'badge-amarelo', 'pendente'];
        return ['Em andamento', 'badge-cinza', 'andamento'];
    }

    // ── Acesso ──────────────────────────────────────────────────────────────

    public static function podePreencher(int $projetoId, ?int $nucleoId): bool
    {
        $uid = (int) Auth::id();
        if ($nucleoId) {
            if (Operacional::pode()) {
                return in_array($nucleoId, array_map('intval', array_column(Operacional::nucleos(), 'id')), true);
            }
            return Permissao::has($uid, 'relatorios.preencher') && Escopo::podeAcessarNucleo($uid, $nucleoId);
        }
        return Permissao::has($uid, 'relatorios.preencher') && in_array($projetoId, Escopo::projetosInteiros($uid), true);
    }

    public static function podeVer(array $rel): bool
    {
        $nucleo = $rel['nucleo_id'] ? (int) $rel['nucleo_id'] : null;
        return self::podePreencher((int) $rel['projeto_id'], $nucleo) || self::noEscopo($rel, ['relatorios.visualizar', 'relatorios.aprovar', 'prestacao_contas.visualizar']);
    }

    /** Quem enviou não aprova o próprio relatório (exceto o administrador geral). */
    public static function podeAvaliar(array $rel): bool
    {
        return $rel['status'] === 'enviado' && self::noEscopo($rel, ['relatorios.aprovar'])
            && ((int) $rel['enviado_por'] !== (int) Auth::id() || Auth::perfil() === 'super_admin');
    }

    private static function noEscopo(array $rel, array $permissoes): bool
    {
        $uid = (int) Auth::id();
        if (!in_array(Auth::perfil(), ['super_admin', 'gestor'], true)) return false;
        if (!array_filter($permissoes, fn($p) => Permissao::has($uid, $p))) return false;
        return $rel['nucleo_id']
            ? Escopo::podeAcessarNucleo($uid, (int) $rel['nucleo_id'])
            : in_array((int) $rel['projeto_id'], Escopo::projetosInteiros($uid), true);
    }

    // ── Leitura ─────────────────────────────────────────────────────────────

    public static function buscar(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare("
            SELECT r.*, m.nome AS modelo_nome, m.tipo, m.secoes AS modelo_secoes, m.min_fotos_aula, m.prazo_dias,
                   p.nome AS projeto_nome, p.logo AS projeto_logo, i.nome AS instituto_nome,
                   n.nome AS nucleo_nome, n.municipio, n.estado,
                   e.nome AS enviado_nome, a.nome AS aprovado_nome
            FROM relatorios r
            JOIN relatorio_modelos m ON m.id = r.modelo_id
            JOIN projetos p   ON p.id = r.projeto_id
            JOIN institutos i ON i.id = p.instituto_id
            LEFT JOIN nucleos n  ON n.id = r.nucleo_id
            LEFT JOIN usuarios e ON e.id = r.enviado_por
            LEFT JOIN usuarios a ON a.id = r.aprovado_por
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) return null;

        $r['conteudo'] = json_decode($r['conteudo'] ?? '', true) ?: [];
        $r['editavel'] = in_array($r['status'], ['rascunho', 'devolvido'], true);

        if (!$r['editavel'] && $r['congelado']) {
            $r = array_merge($r, json_decode($r['congelado'], true));
        } else {
            $r['secoes'] = json_decode($r['modelo_secoes'], true) ?: [];
            $r += self::montar($r);
        }

        $stmt = $db->prepare("SELECT * FROM relatorio_fotos WHERE relatorio_id = ? ORDER BY id");
        $stmt->execute([$id]);
        $r['fotos'] = [];
        foreach ($stmt->fetchAll() as $f) $r['fotos'][$f['secao']][] = $f;

        $stmt = $db->prepare("SELECT ev.*, u.nome FROM relatorio_eventos ev JOIN usuarios u ON u.id = ev.usuario_id WHERE relatorio_id = ? ORDER BY ev.id");
        $stmt->execute([$id]);
        $r['eventos'] = $stmt->fetchAll();
        return $r;
    }

    /** Parte calculada: termo, dados do período, metas e quadro dos relatórios dos núcleos. */
    private static function montar(array $r): array
    {
        $db          = Database::getInstance();
        $consolidado = !$r['nucleo_id'];
        $ids         = $consolidado ? self::nucleosDoProjeto((int) $r['projeto_id'], $r['periodo_inicio'], $r['periodo_fim']) : [(int) $r['nucleo_id']];
        $termo       = Metas::termoVigente((int) $r['projeto_id']);
        $dados       = RelatorioDados::calcular($db, $ids, $r['periodo_inicio'], $r['periodo_fim'], !$consolidado);

        $entregues = [];
        if ($consolidado) {
            $stmt = $db->prepare("
                SELECT r.nucleo_id, r.status, r.periodo_inicio, r.periodo_fim FROM relatorios r JOIN relatorio_modelos m ON m.id = r.modelo_id
                WHERE r.projeto_id = ? AND m.tipo = 'nucleo' AND r.periodo_inicio >= ? AND r.periodo_fim <= ?
            ");
            $stmt->execute([$r['projeto_id'], $r['periodo_inicio'], $r['periodo_fim']]);
            foreach ($stmt->fetchAll() as $x) {
                $entregues[$x['nucleo_id']][$x['status']] = ($entregues[$x['nucleo_id']][$x['status']] ?? 0) + 1;
            }
            // Quantos relatórios de núcleo eram devidos neste período.
            $devidos = 0;
            foreach (self::modelos([(int) $r['projeto_id']], 'nucleo') as $m) {
                foreach (self::periodos($m) as $p) {
                    if ($p['inicio'] >= $r['periodo_inicio'] && $p['fim'] <= $r['periodo_fim']) $devidos++;
                }
            }
            $entregues['devidos'] = $devidos;
        }

        return [
            'termo'     => $termo ? array_intersect_key($termo, array_flip(['id', 'numero', 'concedente', 'processo', 'data_inicio', 'fim_vigente'])) : null,
            'dados'     => $dados,
            'metas'     => Metas::comparar(Metas::doTermo($termo['id'] ?? null), $dados, $consolidado),
            'entregues' => $entregues,
        ];
    }

    /** Ativos + inativados que tiveram aula no período (não somem do relatório). */
    public static function nucleosDoProjeto(int $projetoId, string $inicio, string $fim): array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT id FROM nucleos n WHERE projeto_id = ? AND (status = 'ativo'
                OR EXISTS (SELECT 1 FROM chamadas c WHERE c.nucleo_id = n.id AND c.data_aula BETWEEN ? AND ?))
        ");
        $stmt->execute([$projetoId, $inicio, $fim]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Fotos que podem ser escolhidas para a seção "fotos". */
    public static function fotosDisponiveis(array $r): array
    {
        $db = Database::getInstance();
        if ($r['nucleo_id']) {
            $where = 'a.nucleo_id = ?';
            $id    = $r['nucleo_id'];
        } else {
            // Consolidado: só o que já foi escolhido nos relatórios aprovados dos núcleos.
            $where = "e.id IN (SELECT rf.evidencia_id FROM relatorio_fotos rf JOIN relatorios x ON x.id = rf.relatorio_id
                               WHERE x.projeto_id = ? AND x.nucleo_id IS NOT NULL AND x.status = 'aprovado')";
            $id    = $r['projeto_id'];
        }
        $stmt = $db->prepare("
            SELECT e.id, e.arquivo_path, e.arquivo_original, a.data, a.descricao, n.nome AS nucleo
            FROM atividade_evidencias e JOIN atividades a ON a.id = e.atividade_id JOIN nucleos n ON n.id = a.nucleo_id
            WHERE $where AND e.tipo = 'foto' AND a.data BETWEEN ? AND ? ORDER BY n.nome, a.data, e.id
        ");
        $stmt->execute([$id, $r['periodo_inicio'], $r['periodo_fim']]);
        return $stmt->fetchAll();
    }

    // ── Exigências ──────────────────────────────────────────────────────────

    /** O que ainda impede o envio, em frases prontas para a tela. */
    public static function pendencias(array $r): array
    {
        $falta = [];
        $hoje  = date('Y-m-d');

        if ($hoje < $r['periodo_fim']) {
            $ids  = array_column($r['dados']['nucleos'], 'id');
            $prox = $ids ? self::proximaAula($ids, $r['periodo_fim']) : null;
            if (!$r['nucleo_id'] || $prox) {
                $falta[] = 'O período ainda não terminou' . ($prox ? ': há aula prevista em ' . date('d/m/Y', strtotime($prox)) . '.' : '.');
            }
        }

        foreach ($r['secoes'] as $s) {
            $c = $r['conteudo'][$s['id']] ?? [];
            $n = count($r['fotos'][$s['id']] ?? []);
            $t = '"' . $s['titulo'] . '"';
            $usada = $s['obrigatorio'] || ($s['tipo'] === 'reuniao' && ($n || trim($c['texto'] ?? '') !== ''));
            if (!$usada) continue;

            if (in_array($s['tipo'], ['texto', 'reuniao'], true) && mb_strlen(trim($c['texto'] ?? '')) < 20) {
                $falta[] = "$t: escreva ao menos uma frase completa.";
            }
            if ($s['tipo'] === 'reuniao' && !Metas::data($c['data'] ?? '')) $falta[] = "$t: informe a data.";
            if (in_array($s['tipo'], ['fotos', 'reuniao'], true) && $n < $s['min_fotos']) {
                $falta[] = "$t: " . Texto::qtd($s['min_fotos'] - $n, 'foto', 'fotos') . ' a menos que o mínimo de ' . $s['min_fotos'] . '.';
            }
            if ($s['tipo'] === 'metas') {
                foreach ($r['metas'] as $m) {
                    $j = $c['metas'][$m['id']] ?? [];
                    if ($m['indicador'] === 'livre' && trim($j['alcancado'] ?? '') === '') $falta[] = "$t: informe o resultado de \"{$m['descricao']}\".";
                    if ($m['atingida'] === false && mb_strlen(trim($j['justificativa'] ?? '')) < 10) $falta[] = "$t: justifique \"{$m['descricao']}\", que não foi atingida.";
                }
            }
            if ($s['tipo'] === 'nucleos') {
                foreach ($r['dados']['nucleos'] as $nuc) {
                    $ap = $r['entregues'][$nuc['id']]['aprovado'] ?? 0;
                    if ($ap < ($r['entregues']['devidos'] ?? 0)) $falta[] = "{$nuc['nome']}: $ap de " . Texto::qtd((int) $r['entregues']['devidos'], 'relatório aprovado', 'relatórios aprovados') . ' no período.';
                }
            }
        }

        if ($r['nucleo_id']) {
            $nuc = $r['dados']['nucleos'][0] ?? null;
            if ($nuc && $nuc['sem_registro']) $falta[] = Texto::qtd((int) $nuc['sem_registro'], 'aula', 'aulas') . " sem chamada nem justificativa.";
            if ($nuc && !$nuc['aulas_registradas']) $falta[] = 'Nenhuma aula registrada no período.';
            if ($r['min_fotos_aula'] > 0) {
                foreach ($nuc['aulas'] ?? [] as $a) {
                    if ($a['feita'] && $a['fotos'] < $r['min_fotos_aula']) {
                        $falta[] = 'Aula de ' . date('d/m', strtotime($a['data'])) . ": {$a['fotos']} de " . Texto::qtd((int) $r['min_fotos_aula'], 'foto exigida', 'fotos exigidas') . '.';
                    }
                }
            }
        }
        return $falta;
    }

    private static function proximaAula(array $nucleoIds, string $fim): ?string
    {
        [$w, $p] = Escopo::whereIn($nucleoIds, 'nucleo_id');
        $stmt = Database::getInstance()->prepare("SELECT DISTINCT dia_semana FROM grade_horarios WHERE $w AND status = 'ativo'");
        $stmt->execute($p);
        $dias = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        for ($d = new DateTime('tomorrow'); $dias && $d->format('Y-m-d') <= $fim; $d->modify('+1 day')) {
            if (in_array((int) $d->format('w'), $dias, true)) return $d->format('Y-m-d');
        }
        return null;
    }

    // ── Apresentação ────────────────────────────────────────────────────────

    /**
     * Conteúdo pronto para exibir, igual na tela e no PDF.
     * Blocos: ['campos', [[rótulo, valor]]], ['tabela', cabeçalhos, linhas, larguras],
     * ['texto', string], ['nota', string], ['subtitulo', string], ['fotos', fotos].
     */
    public static function blocos(array $r, array $s): array
    {
        $d   = $r['dados'];
        $n   = $r['nucleo_id'] ? ($d['nucleos'][0] ?? null) : null;
        $c   = $r['conteudo'][$s['id']] ?? [];
        $dt  = fn(?string $x) => $x ? date('d/m/Y', strtotime($x)) : '';
        $pct = fn($v) => $v === null ? 'Sem registro' : "$v%";

        switch ($s['tipo']) {
            case 'identificacao':
                $t = $r['termo'];
                $campos = [['Instituição', $r['instituto_nome']], ['Projeto', $r['projeto_nome']]];
                if ($t) {
                    if ($t['numero'])     $campos[] = ['Termo de fomento', $t['numero']];
                    if ($t['processo'])   $campos[] = ['Processo', $t['processo']];
                    if ($t['concedente']) $campos[] = ['Concedente', $t['concedente']];
                    if ($t['data_inicio']) $campos[] = ['Vigência', $dt($t['data_inicio']) . ' a ' . ($dt($t['fim_vigente']) ?: 'não informado')];
                }
                if ($n) {
                    $campos[] = ['Núcleo', $n['nome']];
                    $campos[] = ['Município', $n['municipio'] . '/' . $n['estado']];
                    if ($n['professores']) $campos[] = [count($n['professores']) === 1 ? 'Professor' : 'Professores', implode(', ', $n['professores'])];
                } else {
                    $campos[] = ['Núcleos', (string) count($d['nucleos'])];
                }
                $campos[] = ['Período', $dt($r['periodo_inicio']) . ' a ' . $dt($r['periodo_fim'])];
                return [['campos', $campos]];

            case 'metas':
                if (!$r['metas']) return [['nota', 'Nenhuma meta cadastrada no termo de fomento deste projeto.']];
                $linhas = [];
                foreach ($r['metas'] as $m) {
                    $j = $c['metas'][$m['id']] ?? [];
                    $linhas[] = [
                        $m['descricao'], $m['previsto'],
                        $m['indicador'] === 'livre' ? ($j['alcancado'] ?? '') : $m['alcancado'],
                        $m['atingida'] === null ? '' : ($m['atingida'] ? 'Atingida' : 'Não atingida'),
                    ];
                }
                $b = [['tabela', ['Meta', 'Previsto', 'Alcançado', 'Situação'], $linhas, [40, 18, 26, 16]]];
                foreach ($r['metas'] as $m) {
                    $j = trim($c['metas'][$m['id']]['justificativa'] ?? '');
                    if ($j !== '') $b[] = ['texto', "Justificativa ({$m['descricao']}): $j"];
                }
                return $b;

            case 'aulas':
                if (!$n) return [['tabela', ['Previstas', 'Realizadas', 'Justificadas', 'Canceladas', 'Sem registro'],
                    [[$d['total']['previstas'], $d['total']['realizadas'], $d['total']['justificadas'], $d['total']['canceladas'], $d['total']['sem_registro']]], [20, 20, 20, 20, 20]]];
                $b = [['campos', [
                    ['Previstas no cronograma', (string) $n['previstas']],
                    ['Realizadas', $n['realizadas'] . ($n['extras'] ? " ({$n['extras']} fora do cronograma)" : '')],
                    ['Não realizadas, justificadas', (string) $n['justificadas']],
                    ['Canceladas', (string) $n['canceladas']],
                    ['Sem registro', (string) $n['sem_registro']],
                    ['Horas de aula', Metas::fmt($n['horas']) . ' h'],
                ]]];
                $linhas = [];
                $posterior = false;
                foreach ($n['aulas'] ?? [] as $a) {
                    $posterior = $posterior || $a['posterior'];
                    $linhas[] = [
                        date('d/m', strtotime($a['data'])) . ($a['inicio'] ? ' ' . substr($a['inicio'], 0, 5) . '-' . substr($a['fim'], 0, 5) : ''),
                        $a['professor'],
                        self::STATUS_AULA[$a['status']] . ($a['posterior'] ? ' *' : '') . ($a['motivo'] && !$a['feita'] ? ': ' . $a['motivo'] : ''),
                        $a['presentes'] === null ? '-' : "{$a['presentes']} de {$a['lista']}",
                        $a['checkin'] ?? '-', (string) $a['fotos'],
                    ];
                }
                if ($linhas) $b[] = ['tabela', ['Data e horário', 'Professor', 'Situação', 'Presentes', 'Check-in', 'Fotos'], $linhas, [20, 22, 27, 12, 12, 7]];
                if ($posterior) $b[] = ['nota', '* Lançada depois da data da aula. O sistema guarda quem lançou e quando.'];
                if ($n['lacunas']) $b[] = ['nota', 'Período anterior ao uso do sistema. Pela grade de horários atual, ' . Texto::qtd(count($n['lacunas']), 'aula', 'aulas')
                    . (count($n['lacunas']) === 1 ? ' não tem' : ' não têm') . ' registro nem comprovação: ' . implode(', ', array_map(fn($l) => date('d/m', strtotime($l['data'])), $n['lacunas'])) . '.'];
                return $b;

            case 'frequencia':
                $t = $n ?? $d['total'];
                $campos = [
                    ['Inscritos no período', (string) $t['inscritos']],
                    ['Participaram de ao menos uma aula', (string) $t['participantes']],
                    ['Frequência média', $pct($t['frequencia'])],
                ];
                if ($n) $campos[] = ['Média de presentes por aula', $n['media_aula'] === null ? 'Sem registro' : Metas::fmt($n['media_aula'])];
                return [['campos', $campos], ['nota', 'Calculado pelas chamadas registradas no sistema.']];

            case 'atividades':
                if (!$n) return [['nota', $d['total']['atividades'] . ' atividades registradas, com ' . $d['total']['fotos'] . ' fotos. O detalhe está no relatório de cada núcleo.']];
                if (empty($n['lista_atividades'])) return [['nota', 'Nenhuma atividade registrada no período.']];
                $b = []; $semana = null;
                foreach ($n['lista_atividades'] as $a) {
                    $seg = date('Y-m-d', strtotime('monday this week', strtotime($a['data'])));
                    if ($seg !== $semana) {
                        $semana = $seg;
                        $b[] = ['subtitulo', 'Semana de ' . date('d/m', strtotime($seg)) . ' a ' . date('d/m', strtotime("$seg +6 days"))];
                    }
                    $b[] = ['texto', date('d/m', strtotime($a['data'])) . ': ' . $a['descricao'] . ($a['observacoes'] ? "\nObservações: " . $a['observacoes'] : '')
                        . ($a['fonte_historico'] ? "\nLançada posteriormente. Comprovação: " . $a['fonte_historico'] : '')];
                }
                return $b;

            case 'nucleos':
                $linhas = [];
                foreach ($d['nucleos'] as $x) {
                    $e = $r['entregues'][$x['id']] ?? [];
                    $linhas[] = [$x['nome'], (string) $x['inscritos'], $pct($x['frequencia']), RelatorioDados::aulas($x) . ($x['lacunas'] ? ' *' : ''), (string) $x['fotos'],
                        ($e['aprovado'] ?? 0) . ' de ' . ($r['entregues']['devidos'] ?? 0)];
                }
                $t = $d['total'];
                $linhas[] = ['Total', (string) $t['inscritos'], $pct($t['frequencia']), RelatorioDados::aulas($t), (string) $t['fotos'], ''];
                $b = [['tabela', ['Núcleo', 'Inscritos', 'Frequência', 'Aulas', 'Fotos', 'Relat. aprovados'], $linhas, [32, 11, 14, 18, 9, 16]]];
                if ($t['lacunas']) $b[] = ['nota', '* Há ' . Texto::qtd(count($t['lacunas']), 'dia', 'dias') . ' da grade de horários atual sem registro nem comprovação, em período anterior ao uso do sistema.'];
                return $b;

            case 'fotos':
                $f = $r['fotos'][$s['id']] ?? [];
                return $f ? [['fotos', $f]] : [['nota', 'Nenhuma foto escolhida.']];

            case 'reuniao':
                $f = $r['fotos'][$s['id']] ?? [];
                $texto = trim($c['texto'] ?? '');
                if ($texto === '' && !$f) return [['nota', 'Sem reunião registrada no período.']];
                $b = [];
                if (!empty($c['data'])) $b[] = ['campos', [['Data', $dt($c['data'])]]];
                if ($texto !== '') $b[] = ['texto', $texto];
                if ($f) $b[] = ['fotos', $f];
                return $b;

            case 'texto':
                $texto = trim($c['texto'] ?? '');
                return $texto !== '' ? [['texto', $texto]] : [['nota', 'Não preenchido.']];

            case 'assinaturas':
                $campos = [];
                if ($r['enviado_em'] && !$r['editavel']) $campos[] = ['Enviado por', $r['enviado_nome'] . ', em ' . date('d/m/Y \à\s H:i', strtotime($r['enviado_em']))];
                if ($r['status'] === 'aprovado') $campos[] = ['Aprovado por', $r['aprovado_nome'] . ', em ' . date('d/m/Y \à\s H:i', strtotime($r['aprovado_em']))];
                if (!$campos) return [['nota', 'Preenchido automaticamente no envio e na aprovação.']];
                if ($r['codigo']) $campos[] = ['Código do documento', strtoupper(implode('-', str_split(substr($r['codigo'], 0, 16), 4)))];
                return [['campos', $campos]];
        }
        return [];
    }

    public static function registrarEvento(int $id, string $acao, ?string $comentario = null): void
    {
        Database::getInstance()->prepare("INSERT INTO relatorio_eventos (relatorio_id, usuario_id, acao, comentario) VALUES (?, ?, ?, ?)")
            ->execute([$id, Auth::id(), $acao, $comentario]);
    }
}
