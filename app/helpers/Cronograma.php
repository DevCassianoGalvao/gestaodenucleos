<?php

/**
 * Lógica central do cronograma de aulas: geração de ocorrências (aulas_previstas)
 * a partir da grade recorrente (grade_horarios), transição de status conforme o
 * tempo passa, e checagem de pendências de justificativa.
 */
class Cronograma
{
    public const DIAS = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];

    /**
     * Gera as ocorrências (aulas_previstas) de um intervalo de datas a partir
     * dos horários ativos em grade_horarios. Idempotente — nunca duplica uma
     * ocorrência já existente para o mesmo (cronograma_id, data).
     *
     * @param int|null $cronogramaId Restringe a um único horário (usado ao criar/editar no admin).
     */
    public static function gerarOcorrenciasIntervalo(PDO $db, string $dataInicio, string $dataFim, ?int $cronogramaId = null): int
    {
        $where  = "gh.status = 'ativo' AND gh.professor_id IS NOT NULL";
        $params = [];
        if ($cronogramaId !== null) {
            $where   .= ' AND gh.id = ?';
            $params[] = $cronogramaId;
        }

        $stmt = $db->prepare("SELECT * FROM grade_horarios gh WHERE $where");
        $stmt->execute($params);
        $horarios = $stmt->fetchAll();
        if (!$horarios) {
            return 0;
        }

        $inseridas = 0;
        $inicio = new DateTime($dataInicio);
        $fim    = new DateTime($dataFim);

        for ($d = clone $inicio; $d <= $fim; $d->modify('+1 day')) {
            $diaSemana = (int) $d->format('w'); // 0=Dom..6=Sáb, igual à coluna dia_semana
            $dataStr   = $d->format('Y-m-d');

            foreach ($horarios as $h) {
                if ((int) $h['dia_semana'] !== $diaSemana) {
                    continue;
                }

                $inseridas += self::inserir($db, $h, $dataStr);
            }
        }

        return $inseridas;
    }

    /** Atalho para gerar ocorrências de uma única data (usado no acesso do professor). */
    public static function gerarOcorrenciasParaData(PDO $db, string $data, ?int $professorId = null): int
    {
        $where  = "gh.status = 'ativo' AND gh.professor_id IS NOT NULL AND gh.dia_semana = ?";
        $params = [(int) (new DateTime($data))->format('w')];
        if ($professorId !== null) {
            $where   .= ' AND gh.professor_id = ?';
            $params[] = $professorId;
        }

        $stmt = $db->prepare("SELECT * FROM grade_horarios gh WHERE $where");
        $stmt->execute($params);
        $horarios = $stmt->fetchAll();
        if (!$horarios) {
            return 0;
        }

        $inseridas = 0;
        foreach ($horarios as $h) $inseridas += self::inserir($db, $h, $data);

        return $inseridas;
    }

    /** Cria a aula do horário nessa data, se ainda não existir. Em feriado, já nasce cancelada. */
    private static function inserir(PDO $db, array $h, string $data): int
    {
        $existe = $db->prepare('SELECT 1 FROM aulas_previstas WHERE cronograma_id = ? AND data = ? LIMIT 1');
        $existe->execute([$h['id'], $data]);
        if ($existe->fetch()) return 0;

        $f = self::feriado($db, $data, (int) $h['nucleo_id']);
        $ins = $db->prepare('
            INSERT IGNORE INTO aulas_previstas
                (cronograma_id, professor_id, nucleo_id, data, horario_inicio, horario_fim, status, motivo_cancelamento, feriado_id, cancelado_por, cancelado_em)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $h['id'], $h['professor_id'], $h['nucleo_id'], $data, $h['horario_inicio'], $h['horario_fim'],
            $f ? 'cancelada' : 'prevista', $f ? 'Feriado: ' . $f['nome'] : null, $f['id'] ?? null, $f['criado_por'] ?? null, $f ? date('Y-m-d H:i:s') : null,
        ]);
        return $ins->rowCount();
    }

    /** Trecho SQL: o feriado `f` vale para o núcleo `n`. */
    private const SQL_FERIADO_NO_NUCLEO = '(f.nucleo_id = n.id OR (f.nucleo_id IS NULL AND (f.projeto_id IS NULL OR f.projeto_id = n.projeto_id)))';

    public static function feriado(PDO $db, string $data, int $nucleoId): ?array
    {
        $stmt = $db->prepare('SELECT f.* FROM feriados f JOIN nucleos n ON n.id = ? WHERE f.data = ? AND ' . self::SQL_FERIADO_NO_NUCLEO . ' ORDER BY f.id LIMIT 1');
        $stmt->execute([$nucleoId, $data]);
        return $stmt->fetch() ?: null;
    }

    /** Cancela as aulas do dia que ainda não têm chamada. Devolve quantas. */
    public static function aplicarFeriado(PDO $db, int $feriadoId): int
    {
        $stmt = $db->prepare("
            UPDATE aulas_previstas ap JOIN nucleos n ON n.id = ap.nucleo_id JOIN feriados f ON f.data = ap.data
            SET ap.status = 'cancelada', ap.motivo_cancelamento = CONCAT('Feriado: ', f.nome), ap.feriado_id = f.id,
                ap.cancelado_por = f.criado_por, ap.cancelado_em = NOW()
            WHERE f.id = ? AND ap.status IN ('prevista', 'justificativa_pendente') AND ap.chamada_id IS NULL AND " . self::SQL_FERIADO_NO_NUCLEO);
        $stmt->execute([$feriadoId]);
        return $stmt->rowCount();
    }

    /**
     * Apaga o feriado e devolve ao cronograma as aulas de hoje em diante. Elas são
     * geradas de novo, porque o horário pode ter mudado ou saído da grade.
     */
    public static function retirarFeriado(PDO $db, array $feriado): int
    {
        $horarios = [];
        if ($feriado['data'] >= date('Y-m-d')) {
            $stmt = $db->prepare('SELECT DISTINCT cronograma_id FROM aulas_previstas WHERE feriado_id = ? AND cronograma_id IS NOT NULL');
            $stmt->execute([$feriado['id']]);
            $horarios = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $db->prepare("DELETE FROM aulas_previstas WHERE feriado_id = ? AND status = 'cancelada' AND chamada_id IS NULL")->execute([$feriado['id']]);
        }
        $db->prepare('DELETE FROM feriados WHERE id = ?')->execute([$feriado['id']]);
        $n = 0;
        foreach ($horarios as $h) $n += self::gerarOcorrenciasIntervalo($db, $feriado['data'], $feriado['data'], (int) $h);
        return $n;
    }

    /**
     * Avança o status das ocorrências cujo horário final já passou:
     * - com `chamada` correspondente → 'realizada';
     * - sem chamada e com o prazo do projeto vencido → 'justificativa_pendente';
     * - sem chamada e ainda no prazo → continua 'prevista' (a chamada pode ser lançada).
     *
     * O prazo é projetos.prazo_chamada_dias: 0 = até o fim do dia da aula,
     * 1 = até o fim do dia seguinte, e assim por diante. Se o prazo for
     * aumentado, pendências que voltaram a caber nele são reabertas.
     */
    public static function atualizarPendencias(PDO $db, ?int $professorId = null): int
    {
        $where  = $professorId !== null ? 'AND ap.professor_id = ?' : '';
        $params = $professorId !== null ? [$professorId] : [];

        $db->prepare("
            UPDATE aulas_previstas ap
            JOIN nucleos n  ON n.id = ap.nucleo_id
            JOIN projetos p ON p.id = n.projeto_id
            SET ap.status = 'prevista'
            WHERE ap.status = 'justificativa_pendente'
              AND " . self::SQL_NO_PRAZO . " $where
        ")->execute($params);

        $stmt = $db->prepare("
            SELECT ap.id, ap.nucleo_id, ap.professor_id, ap.data, ap.chamada_id, " . self::SQL_NO_PRAZO . " AS no_prazo
            FROM aulas_previstas ap
            JOIN nucleos n  ON n.id = ap.nucleo_id
            JOIN projetos p ON p.id = n.projeto_id
            WHERE ap.status = 'prevista'
              AND TIMESTAMP(ap.data, ap.horario_fim) < NOW()
              $where
            ORDER BY ap.data, ap.horario_inicio
        ");
        $stmt->execute($params);

        // Chamada já ligada a outra aula não serve de prova para esta (duas turmas
        // do mesmo professor no mesmo dia), por isso a busca é feita uma a uma.
        $livre = $db->prepare("
            SELECT MIN(c.id) FROM chamadas c
            WHERE c.nucleo_id = ? AND c.professor_id = ? AND c.data_aula = ?
              AND NOT EXISTS (SELECT 1 FROM aulas_previstas o WHERE o.chamada_id = c.id)
        ");
        $upd = $db->prepare("UPDATE aulas_previstas SET status = ?, chamada_id = ? WHERE id = ? AND status = 'prevista'");
        $alteradas = 0;
        foreach ($stmt->fetchAll() as $a) {
            $chamada = $a['chamada_id'];
            if (!$chamada) {
                $livre->execute([$a['nucleo_id'], $a['professor_id'], $a['data']]);
                $chamada = $livre->fetchColumn();
            }
            if ($chamada) {
                $upd->execute(['realizada', $chamada, $a['id']]);
            } elseif (!$a['no_prazo']) {
                $upd->execute(['justificativa_pendente', null, $a['id']]);
            } else {
                continue;
            }
            $alteradas += $upd->rowCount();
        }
        return $alteradas;
    }

    /** Exige os aliases `ap` (aulas_previstas) e `p` (projetos). */
    private const SQL_NO_PRAZO = 'ap.data >= DATE_SUB(CURDATE(), INTERVAL p.prazo_chamada_dias DAY)';

    /** Primeira data em que ainda se pode lançar chamada, dado o prazo do projeto. */
    public static function dataLimite(int $prazoDias): string
    {
        return date('Y-m-d', strtotime("-$prazoDias days"));
    }

    /**
     * Aulas do núcleo que já começaram, ainda sem chamada e dentro do prazo —
     * da mais recente para a mais antiga. $professorId null = de todos (monitor).
     */
    public static function aulasParaLancar(PDO $db, int $nucleoId, ?int $professorId = null): array
    {
        $where  = $professorId !== null ? 'AND ap.professor_id = ?' : '';
        $params = $professorId !== null ? [$nucleoId, $professorId] : [$nucleoId];
        $stmt = $db->prepare("
            SELECT ap.*, u.nome AS professor_nome, n.nome AS nucleo_nome,
                   DATE_ADD(ap.data, INTERVAL p.prazo_chamada_dias DAY) AS prazo_ate
            FROM aulas_previstas ap
            JOIN usuarios u ON u.id = ap.professor_id
            JOIN nucleos n  ON n.id = ap.nucleo_id
            JOIN projetos p ON p.id = n.projeto_id
            WHERE ap.nucleo_id = ? $where
              AND ap.status = 'prevista' AND ap.chamada_id IS NULL
              AND TIMESTAMP(ap.data, ap.horario_inicio) <= DATE_ADD(NOW(), INTERVAL 15 MINUTE)
              AND " . self::SQL_NO_PRAZO . "
            ORDER BY ap.data DESC, ap.horario_inicio DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function temPendencia(PDO $db, int $professorId): bool
    {
        $stmt = $db->prepare(
            "SELECT 1 FROM aulas_previstas WHERE professor_id = ? AND status = 'justificativa_pendente' LIMIT 1"
        );
        $stmt->execute([$professorId]);
        return (bool) $stmt->fetch();
    }

    public static function pendentesDoProfessor(PDO $db, int $professorId): array
    {
        $stmt = $db->prepare("
            SELECT ap.*, n.nome AS nucleo_nome
            FROM aulas_previstas ap
            JOIN nucleos n ON n.id = ap.nucleo_id
            WHERE ap.professor_id = ? AND ap.status = 'justificativa_pendente'
            ORDER BY ap.data ASC, ap.horario_inicio ASC
        ");
        $stmt->execute([$professorId]);
        return $stmt->fetchAll();
    }

    /**
     * Cancela (status='cancelada') as ocorrências futuras ainda 'prevista' de um
     * cronograma — usado quando o admin desativa ou exclui um horário, para que
     * o cronograma não gere pendência para aulas que não vão mais acontecer.
     * Nunca toca ocorrências já resolvidas (realizada/justificada/pendente/cancelada).
     */
    public static function cancelarFuturasPrevistas(PDO $db, int $cronogramaId, int $canceladoPor, string $motivo): int
    {
        $stmt = $db->prepare("
            UPDATE aulas_previstas
            SET status = 'cancelada', cancelado_por = ?, cancelado_em = NOW(), motivo_cancelamento = ?
            WHERE cronograma_id = ? AND status = 'prevista' AND data >= CURDATE()
        ");
        $stmt->execute([$canceladoPor, $motivo, $cronogramaId]);
        return $stmt->rowCount();
    }

    /** Remove ocorrências futuras ainda não resolvidas de um cronograma (usado antes de regenerar após edição). */
    public static function removerFuturasPrevistas(PDO $db, int $cronogramaId): int
    {
        $stmt = $db->prepare(
            "DELETE FROM aulas_previstas WHERE cronograma_id = ? AND status = 'prevista' AND data >= CURDATE()"
        );
        $stmt->execute([$cronogramaId]);
        return $stmt->rowCount();
    }
}
