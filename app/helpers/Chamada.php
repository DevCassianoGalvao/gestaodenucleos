<?php

/** Gravação da chamada, usada pela tela e pelo envio do que foi feito sem internet. */
class Chamada
{
    /**
     * Grava a chamada e liga à aula do cronograma. Devolve o id, ou null se a aula
     * já tem chamada. Precisa rodar dentro de uma transação de quem chama.
     *
     * @param ?array $aula     linha de aulas_previstas; null = fora do cronograma
     * @param int[]  $alunos   quem estava na lista
     * @param array  $presentes ids presentes, como chaves
     * @param array  $extra    colunas a mais em `chamadas` (nomes fixos no código)
     */
    public static function gravar(PDO $db, int $nucleoId, int $professorId, string $data, ?array $aula, array $alunos, array $presentes, array $extra = []): ?int
    {
        // Trava o núcleo: dois toques em "Salvar", ou professor e monitor ao
        // mesmo tempo, não podem gerar duas chamadas da mesma aula.
        $db->prepare('SELECT id FROM nucleos WHERE id = ? FOR UPDATE')->execute([$nucleoId]);
        if ($aula) {
            $livre = $db->prepare('SELECT chamada_id IS NULL FROM aulas_previstas WHERE id = ? FOR UPDATE');
            $livre->execute([$aula['id']]);
            if (!$livre->fetchColumn()) return null;
        } else {
            $existe = $db->prepare('SELECT 1 FROM chamadas WHERE nucleo_id = ? AND professor_id = ? AND data_aula = ? LIMIT 1 FOR UPDATE');
            $existe->execute([$nucleoId, $professorId, $data]);
            if ($existe->fetch()) return null;
        }

        $c = $extra + [
            'nucleo_id' => $nucleoId, 'professor_id' => $professorId, 'data_aula' => $data,
            'registrado_por' => Operacional::ehMonitor() ? Auth::id() : null,
        ];
        $db->prepare('INSERT INTO chamadas (' . implode(', ', array_keys($c)) . ', criado_em) VALUES (' . str_repeat('?, ', count($c)) . 'NOW())')
           ->execute(array_values($c));
        $id = (int) $db->lastInsertId();

        $ins = $db->prepare('INSERT INTO chamada_presencas (chamada_id, aluno_id, presente) VALUES (?, ?, ?)');
        foreach ($alunos as $alunoId) $ins->execute([$id, $alunoId, isset($presentes[$alunoId]) ? 1 : 0]);

        if ($aula) {
            // Aula já justificada continua "justificada": a chamada só complementa o registro.
            $db->prepare("UPDATE aulas_previstas SET chamada_id = ?, status = IF(status = 'justificada', status, 'realizada') WHERE id = ?")
               ->execute([$id, $aula['id']]);
        }
        return $id;
    }
}
