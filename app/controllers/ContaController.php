<?php

/** "Meus dados": cada pessoa cuida do próprio cadastro, em qualquer perfil. */
class ContaController
{
    public function form(): void
    {
        Auth::requireAuth();
        $conta   = $this->conta();
        $errors  = $_SESSION['form_errors'] ?? [];
        $oldData = $_SESSION['form_data']   ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_data']);
        require_once ROOT_PATH . '/app/views/conta.php';
    }

    public function salvar(): void
    {
        Auth::requireAuth();
        Security::verifyCsrf();
        $conta = $this->conta();
        $aluno = $conta['perfil'] === 'aluno';

        // O nome do aluno está nas chamadas e na prestação de contas: quem corrige é o professor.
        $nome     = $aluno ? $conta['nome'] : Security::sanitize($_POST['nome'] ?? '');
        $email    = Security::sanitizeEmail($_POST['email'] ?? '');
        $telefone = Security::sanitize($_POST['telefone'] ?? '');

        $db     = Database::getInstance();
        $errors = [];
        if ($nome === '')                                   $errors['nome'] = 'Escreva seu nome.';
        elseif (mb_strlen($nome) > 150)                     $errors['nome'] = 'Use até 150 letras.';
        if (mb_strlen($telefone) > 20)                      $errors['telefone'] = 'Confira o telefone: ficou longo demais.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
            $errors['email'] = 'Confira o e-mail. Exemplo: nome@provedor.com';
        } elseif (mb_strtolower($email) !== mb_strtolower($conta['email'])) {
            // O e-mail é o acesso da conta: num aparelho esquecido aberto, só o dono troca.
            if (!password_verify((string) ($_POST['senha_atual'] ?? ''), $conta['senha_hash'])) {
                $errors['senha_atual'] = 'Para trocar o e-mail, digite sua senha atual.';
            }
            $dup = $db->prepare("SELECT 1 FROM usuarios WHERE email = ? AND id <> ?");
            $dup->execute([$email, $conta['id']]);
            if ($dup->fetchColumn()) $errors['email'] = 'Este e-mail já é usado por outra pessoa.';
        }

        $foto = $conta['foto'];
        if (!$errors && !empty($_FILES['foto']['name'])) {
            require_once ROOT_PATH . '/app/helpers/Upload.php';
            try {
                $foto = Upload::image($_FILES['foto'], 'fotos', 400, 400, 80);
            } catch (RuntimeException $e) {
                $errors['foto'] = $e->getMessage();
            }
        }

        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = compact('nome', 'email', 'telefone');
            header('Location: ' . APP_URL . '/conta');
            exit;
        }

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ?, foto = ? WHERE id = ?")
               ->execute([$nome, $email, $telefone ?: null, $foto, $conta['id']]);
            if ($aluno) {
                $db->prepare("UPDATE alunos SET email = ?, telefone = ? WHERE usuario_id = ?")
                   ->execute([$email, $telefone ?: null, $conta['id']]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            error_log('[Conta] ' . $e->getMessage());
            if ($foto !== $conta['foto']) Upload::delete($foto);
            $_SESSION['flash_error'] = 'Não foi possível salvar. Tente de novo.';
            header('Location: ' . APP_URL . '/conta');
            exit;
        }

        if ($foto !== $conta['foto'] && $conta['foto']) {
            // A ficha do aluno pode usar o mesmo arquivo.
            $usa = $db->prepare("SELECT 1 FROM alunos WHERE foto = ? LIMIT 1");
            $usa->execute([$conta['foto']]);
            if (!$usa->fetchColumn()) Upload::delete($conta['foto']);
        }

        $_SESSION['nome']  = $nome;
        $_SESSION['email'] = $email;
        $_SESSION['foto']  = $foto;
        if ($email !== $conta['email']) session_regenerate_id(true);
        Security::auditLog('edicao', 'usuarios', (int) $conta['id']);

        $_SESSION['flash_success'] = $email !== $conta['email']
            ? 'Dados salvos. Da próxima vez, entre com o e-mail ' . $email . '.'
            : 'Dados salvos.';
        header('Location: ' . APP_URL . '/conta');
        exit;
    }

    private function conta(): array
    {
        $stmt = Database::getInstance()->prepare("SELECT id, nome, email, telefone, foto, perfil, senha_hash FROM usuarios WHERE id = ?");
        $stmt->execute([Auth::id()]);
        return $stmt->fetch() ?: Auth::logout();
    }
}
