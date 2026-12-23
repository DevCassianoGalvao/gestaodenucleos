<?php

/**
 * Fluxo operacional do núcleo (check-in, chamada, atividade e fotos).
 *
 * Quem opera: professor (núcleos de nucleo_professores) e monitor (perfil
 * gestor com cargo "monitor", núcleos do escopo dele). O monitor registra em
 * nome do professor da aula — `professor_id` é sempre o responsável pela aula
 * e `registrado_por` é quem digitou.
 */
class Operacional
{
    private static ?string $cargo = null;
    private static ?array $nucleos = null;

    public static function ehMonitor(): bool
    {
        if (Auth::perfil() !== 'gestor') return false;
        if (self::$cargo === null) {
            $stmt = Database::getInstance()->prepare("SELECT cargo FROM usuarios WHERE id = ? AND status = 'ativo'");
            $stmt->execute([Auth::id()]);
            self::$cargo = (string) $stmt->fetchColumn();
        }
        return self::$cargo === 'monitor';
    }

    public static function pode(): bool
    {
        return Auth::check() && (Auth::perfil() === 'professor' || self::ehMonitor());
    }

    public static function requer(): void
    {
        Auth::requireAuth();
        if (!self::pode()) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }
    }

    /** Núcleos ativos em que o usuário logado pode registrar aula. */
    public static function nucleos(): array
    {
        if (self::$nucleos !== null) return self::$nucleos;

        $db = Database::getInstance();
        if (Auth::perfil() === 'professor') {
            $where  = 'n.id IN (SELECT nucleo_id FROM nucleo_professores WHERE usuario_id = ?)';
            $params = [Auth::id()];
        } else {
            [$where, $params] = Escopo::whereIn(Escopo::nucleosPermitidos((int) Auth::id()), 'n.id');
        }

        $stmt = $db->prepare("
            SELECT n.id, n.nome, n.municipio, n.latitude, n.longitude, p.nome AS projeto, p.prazo_chamada_dias
            FROM nucleos n JOIN projetos p ON p.id = n.projeto_id
            WHERE n.status = 'ativo' AND $where
            ORDER BY p.nome, n.nome
        ");
        $stmt->execute($params);
        return self::$nucleos = $stmt->fetchAll();
    }

    /**
     * Núcleo em uso. Formulários enviam `nucleo_id` no POST, para que trocar de
     * núcleo em outra aba nunca grave o registro no lugar errado. Fora isso,
     * vale o último escolhido (?nucleo=ID) ou o primeiro da lista.
     */
    public static function nucleo(): ?array
    {
        $porId = array_column(self::nucleos(), null, 'id');
        if (!$porId) return null;

        if (isset($_POST['nucleo_id'])) {
            return $porId[(int) $_POST['nucleo_id']] ?? null;
        }
        $pedido = (int) ($_GET['nucleo'] ?? 0);
        if ($pedido && isset($porId[$pedido])) {
            $_SESSION['nucleo_ativo'] = $pedido;
        }
        return $porId[(int) ($_SESSION['nucleo_ativo'] ?? 0)] ?? reset($porId);
    }

    /** Igual a nucleo(), mas volta ao painel com aviso quando não há núcleo disponível. */
    public static function exigirNucleo(): array
    {
        $nucleo = self::nucleo();
        if (!$nucleo) {
            $_SESSION['flash_error'] = isset($_POST['nucleo_id'])
                ? 'Você não está mais vinculado a esse núcleo. Nada foi gravado.'
                : 'Você não está vinculado a nenhum núcleo.';
            header('Location: ' . APP_URL . '/professor/dashboard');
            exit;
        }
        return $nucleo;
    }

    /** Professores ativos do núcleo — usado quando é o monitor quem registra. */
    public static function professoresDoNucleo(int $nucleoId): array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT u.id, u.nome FROM usuarios u
            JOIN nucleo_professores np ON np.usuario_id = u.id
            WHERE np.nucleo_id = ? AND u.perfil = 'professor' AND u.status = 'ativo'
            ORDER BY u.nome
        ");
        $stmt->execute([$nucleoId]);
        return $stmt->fetchAll();
    }

    /**
     * Professor responsável pelo registro: o próprio usuário, ou — para o
     * monitor — o escolhido no formulário. null = escolha inválida.
     */
    public static function professorResponsavel(int $nucleoId): ?int
    {
        if (!self::ehMonitor()) return (int) Auth::id();
        $escolhido = (int) ($_POST['professor_id'] ?? 0);
        $ids = array_map('intval', array_column(self::professoresDoNucleo($nucleoId), 'id'));
        return in_array($escolhido, $ids, true) ? $escolhido : null;
    }
}
