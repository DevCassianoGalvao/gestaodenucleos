<?php

require_once ROOT_PATH . '/app/helpers/Prestacao.php';

/** Pesquisa de satisfação por link público. Resposta anônima: só núcleo, notas e comentário. */
class PesquisaController
{
    public const PADRAO = ['As aulas atendem ao que você esperava?', 'O professor explica bem e trata todos com respeito?', 'O local das aulas é adequado?', 'Os horários são adequados?', 'Você indicaria o projeto a outra pessoa?'];

    // ── Coordenação ─────────────────────────────────────────────────────────

    public function index(): void
    {
        $projetos  = $this->projetos();
        $pesquisas = [];
        if ($projetos) {
            [$w, $p] = Escopo::whereIn(array_map('intval', array_column($projetos, 'id')), 'q.projeto_id');
            $stmt = Database::getInstance()->prepare("SELECT q.*, pr.nome AS projeto, (SELECT COUNT(*) FROM pesquisa_respostas r WHERE r.pesquisa_id = q.id) AS respostas FROM pesquisas q JOIN projetos pr ON pr.id = q.projeto_id WHERE $w ORDER BY q.id DESC");
            $stmt->execute($p);
            $pesquisas = $stmt->fetchAll();
        }
        require_once ROOT_PATH . '/app/views/pesquisas/index.php';
    }

    public function store(): void
    {
        $ids = array_map('intval', array_column($this->projetos(), 'id'));
        Security::verifyCsrf();
        $pid = (int) ($_POST['projeto_id'] ?? 0);
        if (!in_array($pid, $ids, true)) Auth::negar();
        $titulo    = mb_substr(Security::sanitize($_POST['titulo'] ?? ''), 0, 180);
        $perguntas = array_values(array_filter(array_map(fn($l) => mb_substr(Security::sanitize($l), 0, 200), preg_split('/\R/', (string) ($_POST['perguntas'] ?? '')))));
        if ($titulo === '' || !$perguntas || count($perguntas) > 15) {
            $_SESSION['flash_error'] = 'Informe o título e de 1 a 15 perguntas, uma por linha.';
        } else {
            $db = Database::getInstance();
            $db->prepare("INSERT INTO pesquisas (projeto_id, titulo, perguntas, token, criado_por) VALUES (?, ?, ?, ?, ?)")
               ->execute([$pid, $titulo, json_encode($perguntas, JSON_UNESCAPED_UNICODE), bin2hex(random_bytes(16)), Auth::id()]);
            Security::auditLog('cadastro', 'pesquisas', (int) $db->lastInsertId());
            $_SESSION['flash_success'] = 'Pesquisa criada. Envie o link aos alunos.';
        }
        header('Location: ' . APP_URL . '/admin/pesquisas');
        exit;
    }

    public function alternar(string $id): void
    {
        $q = $this->daEquipe((int) $id);
        Security::verifyCsrf();
        $novo = $q['status'] === 'aberta' ? 'encerrada' : 'aberta';
        Database::getInstance()->prepare("UPDATE pesquisas SET status = ? WHERE id = ?")->execute([$novo, $q['id']]);
        Security::auditLog('edicao', 'pesquisas', (int) $q['id'], ['status' => $q['status']], ['status' => $novo]);
        $_SESSION['flash_success'] = $novo === 'aberta' ? 'Pesquisa reaberta.' : 'Pesquisa encerrada. O link não recebe mais respostas.';
        header('Location: ' . APP_URL . '/admin/pesquisas');
        exit;
    }

    public function resultado(string $id): void
    {
        $q         = $this->daEquipe((int) $id);
        $perguntas = json_decode($q['perguntas'], true);
        $stmt      = Database::getInstance()->prepare("SELECT r.*, n.nome AS nucleo FROM pesquisa_respostas r JOIN nucleos n ON n.id = r.nucleo_id WHERE r.pesquisa_id = ? ORDER BY r.id DESC");
        $stmt->execute([$q['id']]);
        $respostas = $stmt->fetchAll();

        $soma = array_fill(0, count($perguntas), 0);
        $porNucleo = [];
        foreach ($respostas as &$r) {
            $r['notas'] = json_decode($r['notas'], true);
            foreach ($r['notas'] as $i => $n) $soma[$i] += $n;
            $porNucleo[$r['nucleo']][] = array_sum($r['notas']) / count($r['notas']);
        }
        unset($r);
        ksort($porNucleo);
        require_once ROOT_PATH . '/app/views/pesquisas/resultado.php';
    }

    // ── Público ─────────────────────────────────────────────────────────────

    public function responder(string $token): void
    {
        [$pesquisa, $perguntas, $nucleos] = $this->publica($token);
        $enviada = !empty($_SESSION['pesquisa_ok'][$token]);
        unset($_SESSION['pesquisa_ok'][$token]);
        $erro = $_SESSION['flash_error'] ?? null;
        $old  = $_SESSION['form_data'] ?? [];
        unset($_SESSION['flash_error'], $_SESSION['form_data']);
        require_once ROOT_PATH . '/app/views/pesquisas/responder.php';
    }

    public function gravar(string $token): void
    {
        [$pesquisa, $perguntas, $nucleos] = $this->publica($token);
        Security::verifyCsrf();
        $volta = 'Location: ' . APP_URL . '/pesquisa/' . $token;
        if ($pesquisa['status'] !== 'aberta') { header($volta); exit; }
        // Campo invisível: só robô preenche. Finge sucesso e não grava.
        if (($_POST['site'] ?? '') !== '') { $_SESSION['pesquisa_ok'][$token] = true; header($volta); exit; }

        $nid   = (int) ($_POST['nucleo_id'] ?? 0);
        $notas = [];
        foreach (array_keys($perguntas) as $i) {
            $n = (int) ($_POST['nota'][$i] ?? 0);
            if ($n >= 1 && $n <= 5) $notas[$i] = $n;
        }
        if (!in_array($nid, array_map('intval', array_column($nucleos, 'id')), true) || count($notas) !== count($perguntas)) {
            $_SESSION['flash_error'] = 'Escolha o núcleo e dê uma nota em todas as perguntas.';
            $_SESSION['form_data']   = $_POST;
            header($volta);
            exit;
        }
        Database::getInstance()->prepare("INSERT INTO pesquisa_respostas (pesquisa_id, nucleo_id, notas, comentario) VALUES (?, ?, ?, ?)")
            ->execute([$pesquisa['id'], $nid, json_encode($notas), mb_substr(Security::sanitize($_POST['comentario'] ?? ''), 0, 1000) ?: null]);
        $_SESSION['pesquisa_ok'][$token] = true;
        header($volta);
        exit;
    }

    // ── Internos ────────────────────────────────────────────────────────────

    private function publica(string $token): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT q.*, pr.nome AS projeto FROM pesquisas q JOIN projetos pr ON pr.id = q.projeto_id WHERE q.token = ?");
        $stmt->execute([$token]);
        $q = $stmt->fetch();
        if (!$q) {
            http_response_code(404);
            require_once ROOT_PATH . '/app/views/errors/404.php';
            exit;
        }
        $stmt = $db->prepare("SELECT id, nome FROM nucleos WHERE projeto_id = ? AND status = 'ativo' ORDER BY nome");
        $stmt->execute([$q['projeto_id']]);
        return [$q, json_decode($q['perguntas'], true), $stmt->fetchAll()];
    }

    private function projetos(): array
    {
        Auth::requireAdminArea();
        Permissao::requer('pesquisas.editar');
        [$w, $p] = Escopo::whereIn(Escopo::projetosInteiros((int) Auth::id()), 'id');
        $stmt = Database::getInstance()->prepare("SELECT id, nome FROM projetos WHERE $w ORDER BY nome");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private function daEquipe(int $id): array
    {
        $ids  = array_map('intval', array_column($this->projetos(), 'id'));
        $stmt = Database::getInstance()->prepare("SELECT q.*, pr.nome AS projeto FROM pesquisas q JOIN projetos pr ON pr.id = q.projeto_id WHERE q.id = ?");
        $stmt->execute([$id]);
        $q = $stmt->fetch();
        if (!$q || !in_array((int) $q['projeto_id'], $ids, true)) Auth::negar();
        return $q;
    }
}
