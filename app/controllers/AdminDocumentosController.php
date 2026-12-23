<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/Prestacao.php';
require_once ROOT_PATH . '/app/helpers/Upload.php';

/** Contratos, certidões e outros documentos da equipe, com aviso de renovação. */
class AdminDocumentosController
{
    public function index(): void
    {
        $pessoas = $this->pessoas('documentos.visualizar');
        $db      = Database::getInstance();
        $edita   = Permissao::has((int) Auth::id(), 'documentos.editar');
        $docs    = [];
        if ($pessoas) {
            [$w, $p] = Escopo::whereIn(array_map('intval', array_column($pessoas, 'id')), 'usuario_id');
            $stmt = $db->prepare("SELECT * FROM equipe_documentos WHERE $w ORDER BY tipo, COALESCE(validade, emitido_em) DESC, id DESC");
            $stmt->execute($p);
            foreach ($stmt->fetchAll() as $d) {
                // O primeiro de cada tipo é o vigente; os seguintes são histórico.
                $d['atual'] = $d['tipo'] === 'outro' || !array_filter($docs[$d['usuario_id']] ?? [], fn($x) => $x['tipo'] === $d['tipo']);
                $docs[$d['usuario_id']][] = $d;
            }
        }
        $limites = Upload::limites();
        require_once ROOT_PATH . '/app/views/admin/documentos.php';
    }

    public function store(): void
    {
        $ids = array_map('intval', array_column($this->pessoas('documentos.editar'), 'id'));
        Security::verifyCsrf();
        $uid  = (int) ($_POST['usuario_id'] ?? 0);
        $tipo = $_POST['tipo'] ?? '';
        $emi  = Metas::data($_POST['emitido_em'] ?? '');
        $val  = Metas::data($_POST['validade'] ?? '');
        $erro = null;
        if (!in_array($uid, $ids, true)) $erro = 'Selecione a pessoa.';
        elseif (!isset(Prestacao::DOCUMENTOS[$tipo])) $erro = 'Selecione o tipo de documento.';
        elseif (($meses = Prestacao::DOCUMENTOS[$tipo][1]) && !$val) {
            if ($emi) $val = (new DateTime($emi))->modify("+$meses months")->format('Y-m-d');
            else $erro = 'Certidões vencem: informe a data de emissão ou a validade.';
        }
        if (!$erro && $val && $emi && $val < $emi) $erro = 'A validade não pode ser antes da emissão.';
        if (!$erro) {
            try {
                $path = Upload::documento($_FILES['arquivo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'equipe_documentos');
                $db = Database::getInstance();
                $db->prepare("INSERT INTO equipe_documentos (usuario_id, tipo, descricao, arquivo_path, emitido_em, validade, enviado_por) VALUES (?, ?, ?, ?, ?, ?, ?)")
                   ->execute([$uid, $tipo, mb_substr(Security::sanitize($_POST['descricao'] ?? ''), 0, 180) ?: null, $path, $emi, $val, Auth::id()]);
                Security::auditLog('cadastro', 'equipe_documentos', (int) $db->lastInsertId());
                $_SESSION['flash_success'] = 'Documento guardado.' . ($val ? ' Vence em ' . date('d/m/Y', strtotime($val)) . '.' : '');
            } catch (RuntimeException $e) {
                $erro = $e->getMessage();
            }
        }
        if ($erro) $_SESSION['flash_error'] = $erro;
        $this->ir();
    }

    public function excluir(string $id): void
    {
        $ids = array_map('intval', array_column($this->pessoas('documentos.editar'), 'id'));
        Security::verifyCsrf();
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM equipe_documentos WHERE id = ?");
        $stmt->execute([(int) $id]);
        $d = $stmt->fetch();
        if (!$d || !in_array((int) $d['usuario_id'], $ids, true)) Auth::negar();
        $db->prepare("DELETE FROM equipe_documentos WHERE id = ?")->execute([$d['id']]);
        Upload::delete($d['arquivo_path']);
        Security::auditLog('exclusao', 'equipe_documentos', (int) $d['id'], $d);
        $_SESSION['flash_success'] = 'Documento excluído.';
        $this->ir();
    }

    private function pessoas(string $permissao): array
    {
        Auth::requireAdminArea();
        Permissao::requer($permissao);
        [$w, $p] = Escopo::filtroPessoas((int) Auth::id());
        $stmt = Database::getInstance()->prepare("SELECT u.id, u.nome, u.cargo, u.perfil FROM usuarios u WHERE u.status = 'ativo' AND u.perfil IN ('professor','gestor') AND $w ORDER BY u.nome");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private function ir(): never
    {
        header('Location: ' . APP_URL . '/admin/documentos');
        exit;
    }
}
