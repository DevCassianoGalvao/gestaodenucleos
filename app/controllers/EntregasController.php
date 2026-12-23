<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';

/** Entrega de uniformes e materiais aos alunos. Professor, monitor ou equipe com permissão. */
class EntregasController
{
    public function index(): void
    {
        $nucleos = $this->nucleos();
        $nucleo  = array_column($nucleos, null, 'id')[(int) ($_GET['nucleo'] ?? 0)] ?? ($nucleos[0] ?? null);
        $alunos  = $entregas = $itens = [];
        if ($nucleo) {
            $db   = Database::getInstance();
            $stmt = $db->prepare("SELECT id, nome FROM alunos WHERE nucleo_id = ? AND status = 'ativo' ORDER BY nome");
            $stmt->execute([$nucleo['id']]);
            $alunos = $stmt->fetchAll();
            $stmt = $db->prepare("SELECT e.*, a.nome AS aluno, u.nome AS por FROM entregas e JOIN alunos a ON a.id = e.aluno_id LEFT JOIN usuarios u ON u.id = e.registrado_por WHERE e.nucleo_id = ? ORDER BY e.data_entrega DESC, a.nome");
            $stmt->execute([$nucleo['id']]);
            $entregas = $stmt->fetchAll();
            foreach ($entregas as $e) $itens[$e['item']] = ($itens[$e['item']] ?? 0) + $e['quantidade'];
        }
        require_once ROOT_PATH . '/app/views/entregas.php';
    }

    public function store(): void
    {
        $nucleo = array_column($this->nucleos(), null, 'id')[(int) ($_POST['nucleo_id'] ?? 0)] ?? Auth::negar();
        Security::verifyCsrf();
        $item = mb_substr(Security::sanitize($_POST['item'] ?? ''), 0, 120);
        $data = Metas::data($_POST['data_entrega'] ?? '');
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ?");
        $stmt->execute([$nucleo['id']]);
        $alunos = array_intersect(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), array_map('intval', (array) ($_POST['alunos'] ?? [])));

        if ($item === '' || !$data || $data > date('Y-m-d') || !$alunos) {
            $_SESSION['flash_error'] = 'Informe o item, a data (até hoje) e marque quem recebeu.';
        } else {
            $ins = $db->prepare("INSERT INTO entregas (nucleo_id, aluno_id, item, tamanho, quantidade, data_entrega, registrado_por) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $db->beginTransaction();
            foreach ($alunos as $a) {
                $ins->execute([$nucleo['id'], $a, $item, mb_substr(Security::sanitize($_POST['tamanho'][$a] ?? ''), 0, 20) ?: null, max(1, min(99, (int) ($_POST['quantidade'] ?? 1))), $data, Auth::id()]);
            }
            $db->commit();
            Security::auditLog('cadastro', 'entregas', (int) $nucleo['id']);
            $_SESSION['flash_success'] = 'Entrega registrada para ' . Texto::qtd(count($alunos), 'pessoa', 'pessoas') . '.';
        }
        $this->ir((int) $nucleo['id']);
    }

    public function excluir(string $id): void
    {
        $nucleos = array_column($this->nucleos(), null, 'id');
        Security::verifyCsrf();
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM entregas WHERE id = ?");
        $stmt->execute([(int) $id]);
        $e = $stmt->fetch();
        if (!$e || !isset($nucleos[$e['nucleo_id']])) Auth::negar();
        $db->prepare("DELETE FROM entregas WHERE id = ?")->execute([$e['id']]);
        Security::auditLog('exclusao', 'entregas', (int) $e['id'], $e);
        $_SESSION['flash_success'] = 'Entrega excluída.';
        $this->ir((int) $e['nucleo_id']);
    }

    private function nucleos(): array
    {
        Auth::requireAuth();
        if (Operacional::pode()) return Operacional::nucleos();
        Auth::requireAdminArea();
        Permissao::requer('entregas.editar');
        [$w, $p] = Escopo::whereIn(Escopo::nucleosPermitidos((int) Auth::id()), 'n.id');
        $stmt = Database::getInstance()->prepare("SELECT n.id, n.nome, pr.nome AS projeto FROM nucleos n JOIN projetos pr ON pr.id = n.projeto_id WHERE n.status = 'ativo' AND $w ORDER BY pr.nome, n.nome");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private function ir(int $nucleoId): never
    {
        header('Location: ' . APP_URL . '/entregas?nucleo=' . $nucleoId);
        exit;
    }
}
