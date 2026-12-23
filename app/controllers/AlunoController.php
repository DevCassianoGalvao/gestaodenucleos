<?php

require_once ROOT_PATH . '/app/helpers/Aluno.php';

class AlunoController
{
    public function dashboard(): void
    {
        Auth::requireRole('aluno');
        $db     = Database::getInstance();
        $userId = Auth::id();

        // Dados do aluno
        $stmt = $db->prepare("
            SELECT a.*, n.nome AS nucleo, p.nome AS projeto
            FROM alunos a
            JOIN nucleos n ON n.id = a.nucleo_id
            JOIN projetos p ON p.id = n.projeto_id
            WHERE a.usuario_id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $aluno = $stmt->fetch();

        $presencas      = [];
        $comunicados    = [];
        $proximasAulas  = [];

        if ($aluno) {
            $nucleoId = $aluno['nucleo_id'];

            // Últimas 10 presenças
            $stmt = $db->prepare("
                SELECT c.data_aula, cp.presente
                FROM chamada_presencas cp
                JOIN chamadas c ON c.id = cp.chamada_id
                WHERE cp.aluno_id = ?
                ORDER BY c.data_aula DESC
                LIMIT 10
            ");
            $stmt->execute([$aluno['id']]);
            $presencas = $stmt->fetchAll();

            // Próximas aulas (grade de horários)
            $stmt = $db->prepare("
                SELECT dia_semana, horario_inicio, horario_fim
                FROM grade_horarios
                WHERE nucleo_id = ?
                ORDER BY dia_semana, horario_inicio
            ");
            $stmt->execute([$nucleoId]);
            $proximasAulas = $stmt->fetchAll();
        }

        $data = compact('aluno', 'presencas', 'comunicados', 'proximasAulas');
        require_once ROOT_PATH . '/app/views/aluno/dashboard.php';
    }

    /** "Minha ficha": o aluno, ou a família, completa responsável, emergência, saúde e imagem. */
    public function ficha(): void
    {
        $aluno   = $this->meuCadastro();
        $errors  = $_SESSION['form_errors'] ?? [];
        $oldData = $_SESSION['form_data']   ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_data']);
        require_once ROOT_PATH . '/app/views/aluno/ficha.php';
    }

    public function salvarFicha(): void
    {
        $aluno = $this->meuCadastro();
        Security::verifyCsrf();
        // A data de nascimento só é pedida quando falta: ela está nos relatórios, quem corrige é o professor.
        $nasc = $aluno['data_nascimento'];
        if (!$nasc) {
            $d = DateTime::createFromFormat('!Y-m-d', (string) ($_POST['data_nascimento'] ?? ''));
            if ($d && $d->format('Y-m-d') === $_POST['data_nascimento'] && $d <= new DateTime('today')) $nasc = $d->format('Y-m-d');
        }
        [$ficha, $errors] = Aluno::lerFicha($nasc, true);
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            header('Location: ' . APP_URL . '/aluno/ficha');
            exit;
        }
        $db = Database::getInstance();
        $db->prepare('UPDATE alunos SET data_nascimento = ? WHERE id = ?')->execute([$nasc, $aluno['id']]);
        Aluno::salvarFicha($db, (int) $aluno['id'], $ficha, (int) Auth::id());
        Security::auditLog('edicao', 'alunos', (int) $aluno['id']);
        $_SESSION['flash_success'] = 'Ficha salva.';
        header('Location: ' . APP_URL . '/aluno/dashboard');
        exit;
    }

    private function meuCadastro(): array
    {
        Auth::requireRole('aluno');
        $stmt = Database::getInstance()->prepare('SELECT * FROM alunos WHERE usuario_id = ? LIMIT 1');
        $stmt->execute([Auth::id()]);
        return $stmt->fetch() ?: Auth::negar();
    }
}
