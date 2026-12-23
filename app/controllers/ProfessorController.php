<?php

class ProfessorController
{
    public function dashboard(): void
    {
        Operacional::requer();
        $db        = Database::getInstance();
        $profId    = Auth::id();

        require_once ROOT_PATH . '/app/helpers/Cronograma.php';
        $monitor = Operacional::ehMonitor();
        $nucleo  = Operacional::nucleo();
        $aulasParaLancar = [];

        $stats = ['total_alunos' => 0, 'presentes_ultima' => 0, 'alunos_faltosos' => 0];
        $ultimaChamada      = null;
        $aniversariantes    = [];

        $mes = null;
        $metas = [];

        if ($nucleo) {
            $nucleoId = (int) $nucleo['id'];
            if ($monitor) {
                Cronograma::gerarOcorrenciasParaData($db, date('Y-m-d'));
            }
            $aulasParaLancar = Cronograma::aulasParaLancar($db, $nucleoId, $monitor ? null : $profId);

            $stats['total_alunos'] = (int) $db->prepare(
                "SELECT COUNT(*) FROM alunos WHERE nucleo_id = ? AND status = 'ativo'"
            )->execute([$nucleoId]) ? $db->query(
                "SELECT COUNT(*) FROM alunos WHERE nucleo_id = $nucleoId AND status = 'ativo'"
            )->fetchColumn() : 0;

            // Última chamada
            $stmt = $db->prepare(
                "SELECT id, data_aula FROM chamadas WHERE nucleo_id = ? ORDER BY data_aula DESC LIMIT 1"
            );
            $stmt->execute([$nucleoId]);
            $ultimaChamada = $stmt->fetch();

            if ($ultimaChamada) {
                $stats['presentes_ultima'] = (int) $db->prepare(
                    "SELECT COUNT(*) FROM chamada_presencas WHERE chamada_id = ? AND presente = 1"
                )->execute([$ultimaChamada['id']]) ? $db->query(
                    "SELECT COUNT(*) FROM chamada_presencas WHERE chamada_id = {$ultimaChamada['id']} AND presente = 1"
                )->fetchColumn() : 0;
            }

            // Quem está sumindo e ainda não teve conversa com a família
            require_once ROOT_PATH . '/app/helpers/Aluno.php';
            $stats['alunos_faltosos'] = count(array_filter(Aluno::faltando($db, [$nucleoId]), fn($a) => !$a['falado']));

            // Aniversariantes
            $stmt = $db->prepare("
                SELECT nome, data_nascimento, foto
                FROM alunos
                WHERE nucleo_id = ?
                  AND MONTH(data_nascimento) = MONTH(CURDATE())
                  AND status = 'ativo'
                ORDER BY DAY(data_nascimento)
            ");
            $stmt->execute([$nucleoId]);
            $aniversariantes = $stmt->fetchAll();
        }

        if ($nucleo) {
            require_once ROOT_PATH . '/app/helpers/Metas.php';
            require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
            $dadosMes = RelatorioDados::calcular($db, [$nucleoId], date('Y-m-01'), date('Y-m-t'), false);
            $mes      = $dadosMes['nucleos'][0] ?? null;
            $stmt = $db->prepare("SELECT projeto_id FROM nucleos WHERE id = ?");
            $stmt->execute([$nucleoId]);
            $termo = Metas::termoVigente((int) $stmt->fetchColumn());
            foreach (Metas::comparar(Metas::doTermo($termo['id'] ?? null), $dadosMes, false) as $m) {
                $metas[$m['indicador']] = $m['alvo'];
            }
        }

        $data = compact('mes', 'metas', 'nucleo', 'monitor', 'aulasParaLancar', 'stats', 'ultimaChamada', 'aniversariantes');
        require_once ROOT_PATH . '/app/views/professor/dashboard.php';
    }
}
