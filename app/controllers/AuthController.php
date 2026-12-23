<?php

class AuthController
{
    public function redirectDashboard(): void
    {
        if (Auth::check()) {
            header('Location: ' . Auth::dashboardUrl());
        } else {
            header('Location: ' . APP_URL . '/login');
        }
        exit;
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: ' . Auth::dashboardUrl());
            exit;
        }

        $error   = $_SESSION['login_error'] ?? null;
        $success = $_SESSION['login_success'] ?? null;
        $email   = $_SESSION['login_email'] ?? '';
        unset($_SESSION['login_error'], $_SESSION['login_success'], $_SESSION['login_email']);

        require_once ROOT_PATH . '/app/views/auth/login.php';
    }

    public function processLogin(): void
    {
        Security::verifyCsrf();

        $email = Security::sanitizeEmail($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($email === '' || $senha === '') {
            $this->loginError('Preencha todos os campos.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->loginError('E-mail ou senha incorretos.');
            return;
        }

        if (Security::isRateLimited($email)) {
            $this->loginError(
                'Muitas tentativas de login. Aguarde ' . LOGIN_LOCKOUT_MINUTES . ' minutos.'
            );
            return;
        }

        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT * FROM usuarios
             WHERE email = ?
             LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($senha, $user['senha_hash'])) {
            Security::recordLoginAttempt($email, false);
            $this->loginError('E-mail ou senha incorretos. Se a senha apareceu sozinha, o navegador pode ter guardado uma antiga: apague e digite de novo.');
            return;
        }

        if ($user['status'] !== 'ativo') {
            $this->loginError('Conta inativa. Entre em contato com o administrador.');
            return;
        }

        Security::recordLoginAttempt($email, true);
        Auth::login($user);
        if (!empty($user['trocar_senha']) || Security::ehSenhaPadrao($senha)) {
            $_SESSION['trocar_senha'] = true;
        }
        Security::auditLog('login', 'usuarios', $user['id']);

        header('Location: ' . Auth::dashboardUrl());
        exit;
    }

    public function formSenha(): void
    {
        Auth::requireAuth();
        $obrigatoria = !empty($_SESSION['trocar_senha']);
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        require_once ROOT_PATH . '/app/views/auth/senha.php';
    }

    public function trocarSenha(): void
    {
        Auth::requireAuth();
        Security::verifyCsrf();

        $atual = (string) ($_POST['senha_atual'] ?? '');
        $nova  = (string) ($_POST['senha'] ?? '');

        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([Auth::id()]);
        $eu = $stmt->fetch() ?: ['senha_hash' => ''];

        $errors = [];
        if (!password_verify($atual, $eu['senha_hash'])) $errors['senha_atual'] = 'Senha atual incorreta.';
        if (strlen($nova) < 8)                         $errors['senha'] = 'A nova senha deve ter ao menos 8 caracteres.';
        elseif ($nova === $atual)                      $errors['senha'] = 'A nova senha deve ser diferente da atual.';
        elseif (Security::ehSenhaPadrao($nova))        $errors['senha'] = 'Essa é uma senha padrão conhecida. Escolha outra.';
        if ($nova !== ($_POST['senha_confirm'] ?? '')) $errors['senha_confirm'] = 'As senhas não coincidem.';

        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            header('Location: ' . APP_URL . '/senha');
            exit;
        }

        $db->prepare("UPDATE usuarios SET senha_hash = ?" . (isset($eu['trocar_senha']) ? ', trocar_senha = 0' : '') . " WHERE id = ?")
           ->execute([password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]), Auth::id()]);
        unset($_SESSION['trocar_senha']);
        session_regenerate_id(true);
        Security::auditLog('troca_senha', 'usuarios', Auth::id());

        $_SESSION['flash_success'] = 'Senha alterada.';
        header('Location: ' . Auth::dashboardUrl());
        exit;
    }

    public function logout(): void
    {
        if (Auth::check()) {
            Security::auditLog('logout', 'usuarios', Auth::id());
        }
        Auth::logout();
    }

    private function loginError(string $msg): never
    {
        $_SESSION['login_error'] = $msg;
        $_SESSION['login_email'] = Security::sanitizeEmail($_POST['email'] ?? '');
        header('Location: ' . APP_URL . '/login');
        exit;
    }
}
