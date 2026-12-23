<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';

/**
 * Termo de Fomento do projeto: identificação, vigência, valor, aditivos,
 * metas, prazos da prestação de contas e documentos anexados.
 */
class AdminTermosFomentoController
{
    public function index(string $projetoId): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.visualizar');
        $projetoId = (int) $projetoId;

        if (!Escopo::podeAcessarProjeto(Auth::id(), $projetoId)) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT p.*, i.nome AS instituto_nome FROM projetos p JOIN institutos i ON i.id=p.instituto_id WHERE p.id=? LIMIT 1");
        $stmt->execute([$projetoId]);
        $projeto = $stmt->fetch();

        if (!$projeto) {
            $_SESSION['flash_error'] = 'Projeto não encontrado.';
            header('Location: ' . APP_URL . '/admin/projetos');
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM termos_fomento WHERE projeto_id = ? ORDER BY criado_em DESC");
        $stmt->execute([$projetoId]);
        $termos = $stmt->fetchAll();

        foreach ($termos as &$t) {
            $anexosStmt = $db->prepare("SELECT * FROM termo_fomento_anexos WHERE termo_fomento_id = ? ORDER BY criado_em DESC");
            $anexosStmt->execute([$t['id']]);
            $t = Metas::comAditivos($t);
            $t['anexos'] = $anexosStmt->fetchAll();
            $t['total_metas'] = count(Metas::doTermo((int) $t['id']));
        }
        unset($t);

        $data = compact('projeto', 'termos');
        require_once ROOT_PATH . '/app/views/admin/termos/index.php';
    }

    public function formNovo(string $projetoId): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        $projetoId = (int) $projetoId;

        if (!Escopo::podeAcessarProjeto(Auth::id(), $projetoId)) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM projetos WHERE id=? LIMIT 1");
        $stmt->execute([$projetoId]);
        $projeto = $stmt->fetch();
        if (!$projeto) {
            $_SESSION['flash_error'] = 'Projeto não encontrado.';
            header('Location: ' . APP_URL . '/admin/projetos');
            exit;
        }

        $termo   = null;
        $errors  = $_SESSION['form_errors'] ?? [];
        $oldData = $_SESSION['form_data']   ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_data']);

        require_once ROOT_PATH . '/app/views/admin/termos/form.php';
    }

    public function store(string $projetoId): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        Security::verifyCsrf();
        $projetoId = (int) $projetoId;

        if (!Escopo::podeAcessarProjeto(Auth::id(), $projetoId)) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        [$dados, $errors] = $this->validar($_POST);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos/novo');
            exit;
        }

        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO termos_fomento (projeto_id, numero, descricao, data_inicio, data_fim, observacoes, concedente, processo, valor, primeiro_repasse, criado_por, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $projetoId, $dados['numero'] ?: null, $dados['descricao'] ?: null,
            $dados['data_inicio'] ?: null, $dados['data_fim'] ?: null, $dados['observacoes'] ?: null,
            $dados['concedente'] ?: null, $dados['processo'] ?: null, $dados['valor'], $dados['primeiro_repasse'] ?: null,
            Auth::id(),
        ]);
        $id = $db->lastInsertId();

        Security::auditLog('cadastro', 'termos_fomento', $id);
        $_SESSION['flash_success'] = 'Termo de fomento cadastrado.';
        header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
        exit;
    }

    public function formEditar(string $id): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        [$termo, $projetoId] = $this->buscarComEscopo((int) $id);

        $errors  = $_SESSION['form_errors'] ?? [];
        $oldData = $_SESSION['form_data']   ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_data']);

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM projetos WHERE id=? LIMIT 1");
        $stmt->execute([$projetoId]);
        $projeto = $stmt->fetch();

        require_once ROOT_PATH . '/app/views/admin/termos/form.php';
    }

    public function update(string $id): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        Security::verifyCsrf();
        [$termo, $projetoId] = $this->buscarComEscopo((int) $id);

        [$dados, $errors] = $this->validar($_POST);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            header('Location: ' . APP_URL . '/admin/termos/' . $id . '/editar');
            exit;
        }

        $db = Database::getInstance();
        $db->prepare(
            "UPDATE termos_fomento SET numero=?, descricao=?, data_inicio=?, data_fim=?, observacoes=?, concedente=?, processo=?, valor=?, primeiro_repasse=? WHERE id=?"
        )->execute([
            $dados['numero'] ?: null, $dados['descricao'] ?: null,
            $dados['data_inicio'] ?: null, $dados['data_fim'] ?: null, $dados['observacoes'] ?: null,
            $dados['concedente'] ?: null, $dados['processo'] ?: null, $dados['valor'], $dados['primeiro_repasse'] ?: null,
            $termo['id'],
        ]);

        Security::auditLog('edicao', 'termos_fomento', $termo['id']);
        $_SESSION['flash_success'] = 'Termo de fomento atualizado.';
        header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
        exit;
    }

    public function mudarStatus(string $id): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        Security::verifyCsrf();
        [$termo, $projetoId] = $this->buscarComEscopo((int) $id);

        $novoStatus = Security::sanitize($_POST['status'] ?? '');
        if (!in_array($novoStatus, ['ativo', 'encerrado', 'suspenso'], true)) {
            $_SESSION['flash_error'] = 'Status inválido.';
            header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
            exit;
        }

        $db = Database::getInstance();
        $db->prepare("UPDATE termos_fomento SET status=? WHERE id=?")->execute([$novoStatus, $termo['id']]);

        Security::auditLog('edicao', 'termos_fomento', $termo['id']);
        $_SESSION['flash_success'] = 'Status do termo atualizado.';
        header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
        exit;
    }

    public function storeAnexo(string $id): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        Security::verifyCsrf();
        [$termo, $projetoId] = $this->buscarComEscopo((int) $id);

        if (empty($_FILES['arquivo']['name'])) {
            $_SESSION['flash_error'] = 'Selecione um arquivo.';
            header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
            exit;
        }

        try {
            require_once ROOT_PATH . '/app/helpers/Upload.php';
            $path = Upload::pdf($_FILES['arquivo'], 'termos_fomento');
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
            exit;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO termo_fomento_anexos (termo_fomento_id, nome_arquivo, arquivo_path, tamanho_bytes, enviado_por, criado_em)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $termo['id'], Security::sanitize($_FILES['arquivo']['name']), $path,
            $_FILES['arquivo']['size'] ?? null, Auth::id(),
        ]);

        Security::auditLog('cadastro', 'termo_fomento_anexos', $db->lastInsertId());
        $_SESSION['flash_success'] = 'Anexo enviado.';
        header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/termos');
        exit;
    }

    public function excluirAnexo(string $anexoId): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.editar');
        Security::verifyCsrf();
        $anexoId = (int) $anexoId;

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT a.*, t.projeto_id FROM termo_fomento_anexos a
            JOIN termos_fomento t ON t.id = a.termo_fomento_id
            WHERE a.id = ? LIMIT 1
        ");
        $stmt->execute([$anexoId]);
        $anexo = $stmt->fetch();

        if (!$anexo || !Escopo::podeAcessarProjeto(Auth::id(), (int) $anexo['projeto_id'])) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        require_once ROOT_PATH . '/app/helpers/Upload.php';
        Upload::delete($anexo['arquivo_path']);
        $db->prepare("DELETE FROM termo_fomento_anexos WHERE id=?")->execute([$anexoId]);

        Security::auditLog('exclusao', 'termo_fomento_anexos', $anexoId);
        $_SESSION['flash_success'] = 'Anexo removido.';
        header('Location: ' . APP_URL . '/admin/projetos/' . $anexo['projeto_id'] . '/termos');
        exit;
    }

    /** Página do termo: resumo, metas, aditivos e prazos. */
    public function show(string $id): void
    {
        Auth::requireAdminArea();
        Permissao::requer('termos_fomento.visualizar');
        [$termo, $projetoId] = $this->buscarComEscopo((int) $id);
        $db    = Database::getInstance();
        $termo = Metas::comAditivos($termo);
        $metas = Metas::doTermo((int) $termo['id']);

        $stmt = $db->prepare("SELECT z.*, u.nome AS concluido_nome FROM prazos z LEFT JOIN usuarios u ON u.id = z.concluido_por WHERE termo_fomento_id = ? ORDER BY concluido_em IS NOT NULL, data_limite");
        $stmt->execute([$termo['id']]);
        $prazos = $stmt->fetchAll();
        $stmt = $db->prepare("SELECT nome FROM projetos WHERE id = ?");
        $stmt->execute([$projetoId]);
        $projetoNome = (string) $stmt->fetchColumn();
        $edita = $this->podeRegras($projetoId);
        require_once ROOT_PATH . '/app/views/admin/termos/show.php';
    }

    /** Inclui meta, aditivo ou prazo. */
    public function storeItem(string $id): void
    {
        [$termo] = $this->itemDoTermo((int) $id);
        $db   = Database::getInstance();
        $txt  = fn(string $k, int $max = 255) => mb_substr(Security::sanitize($_POST[$k] ?? ''), 0, $max);
        $erro = null;
        $tab  = $_POST['tipo'] ?? '';

        if ($tab === 'meta') {
            $ind   = isset(Metas::INDICADORES[$_POST['indicador'] ?? '']) ? $_POST['indicador'] : null;
            $valor = Metas::decimal($_POST['valor'] ?? '');
            $desc  = $txt('descricao') ?: ($ind && $ind !== 'livre' ? Metas::INDICADORES[$ind][0] : '');
            if (!$ind || $valor === null || $valor <= 0) $erro = 'Escolha o indicador e informe um valor maior que zero.';
            elseif ($desc === '') $erro = 'Descreva a meta.';
            else $db->prepare("INSERT INTO termo_metas (termo_fomento_id, indicador, descricao, valor, unidade, ordem) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$termo['id'], $ind, $desc, $valor, $txt('unidade', 40) ?: null, count(Metas::doTermo((int) $termo['id']))]);
        } elseif ($tab === 'aditivo') {
            $valor = trim($_POST['novo_valor'] ?? '') === '' ? null : Metas::decimal($_POST['novo_valor']);
            $fim   = Metas::data($_POST['nova_data_fim'] ?? '');
            if ($txt('numero') === '') $erro = 'Informe o número do aditivo.';
            elseif ($valor === null && trim($_POST['novo_valor'] ?? '') !== '') $erro = 'Valor inválido.';
            elseif ($fim && $termo['data_inicio'] && $fim < $termo['data_inicio']) $erro = 'A nova data final é anterior ao início do termo.';
            else $db->prepare("INSERT INTO termo_aditivos (termo_fomento_id, numero, data_assinatura, nova_data_fim, novo_valor, descricao, criado_por) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$termo['id'], $txt('numero', 100), Metas::data($_POST['data_assinatura'] ?? ''), $fim, $valor, $txt('descricao', 2000) ?: null, Auth::id()]);
        } elseif ($tab === 'prazo') {
            $data = Metas::data($_POST['data_limite'] ?? '');
            if ($txt('titulo', 180) === '' || !$data) $erro = 'Informe o que precisa ser entregue e a data limite.';
            else $db->prepare("INSERT INTO prazos (termo_fomento_id, titulo, data_limite, observacoes, criado_por) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$termo['id'], $txt('titulo', 180), $data, $txt('observacoes', 2000) ?: null, Auth::id()]);
        } else {
            $erro = 'Item inválido.';
        }
        if ($erro) {
            $_SESSION['flash_error'] = $erro;
        } else {
            Security::auditLog('cadastro', ['meta' => 'termo_metas', 'aditivo' => 'termo_aditivos', 'prazo' => 'prazos'][$tab], (int) $db->lastInsertId());
            $_SESSION['flash_success'] = ['meta' => 'Meta incluída.', 'aditivo' => 'Aditivo registrado.', 'prazo' => 'Prazo incluído.'][$tab];
        }
        header('Location: ' . APP_URL . '/admin/termos/' . $termo['id']);
        exit;
    }

    public function excluirItem(string $id): void
    {
        [$termo] = $this->itemDoTermo((int) $id);
        $tabela = ['meta' => 'termo_metas', 'aditivo' => 'termo_aditivos', 'prazo' => 'prazos'][$_POST['tipo'] ?? ''] ?? null;
        if ($tabela) {
            $itemId = (int) ($_POST['item_id'] ?? 0);
            $db   = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM $tabela WHERE id = ? AND termo_fomento_id = ?");
            $stmt->execute([$itemId, $termo['id']]);
            if ($antes = $stmt->fetch()) {
                $db->prepare("DELETE FROM $tabela WHERE id = ?")->execute([$itemId]);
                Security::auditLog('exclusao', $tabela, $itemId, $antes);
                $_SESSION['flash_success'] = 'Item excluído.';
            }
        }
        header('Location: ' . APP_URL . '/admin/termos/' . $termo['id']);
        exit;
    }

    public function concluirPrazo(string $id): void
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM prazos WHERE id = ?");
        $stmt->execute([(int) $id]);
        $prazo = $stmt->fetch() ?: Auth::negar();
        $this->itemDoTermo((int) $prazo['termo_fomento_id']);
        $feito = !$prazo['concluido_em'];
        $db->prepare("UPDATE prazos SET concluido_em = ?, concluido_por = ? WHERE id = ?")
           ->execute([$feito ? date('Y-m-d H:i:s') : null, $feito ? Auth::id() : null, $prazo['id']]);
        Security::auditLog('edicao', 'prazos', (int) $prazo['id']);
        $_SESSION['flash_success'] = $feito ? 'Prazo marcado como cumprido.' : 'Prazo reaberto.';
        header('Location: ' . APP_URL . '/admin/termos/' . $prazo['termo_fomento_id']);
        exit;
    }

    // ── Internos ────────────────────────────────────────────────────────────

    private function validar(array $post): array
    {
        $dados = [
            'numero'       => Security::sanitize($post['numero']       ?? ''),
            'descricao'    => Security::sanitize($post['descricao']    ?? ''),
            'data_inicio'  => Security::sanitize($post['data_inicio']  ?? ''),
            'data_fim'     => Security::sanitize($post['data_fim']     ?? ''),
            'observacoes'  => Security::sanitize($post['observacoes']  ?? ''),
        ];
        $errors = [];
        $dados += [
            'concedente'       => mb_substr(Security::sanitize($post['concedente'] ?? ''), 0, 180),
            'processo'         => mb_substr(Security::sanitize($post['processo'] ?? ''), 0, 100),
            'primeiro_repasse' => Metas::data($post['primeiro_repasse'] ?? ''),
            'valor'            => trim($post['valor'] ?? '') === '' ? null : Metas::decimal($post['valor']),
        ];
        if ($dados['valor'] === null && trim($post['valor'] ?? '') !== '') $errors['valor'] = 'Valor inválido. Ex: 1.250.000,00';
        if ($dados['data_inicio'] && $dados['data_fim'] && $dados['data_fim'] < $dados['data_inicio']) {
            $errors['data_fim'] = 'Data final não pode ser antes da data inicial.';
        }
        return [$dados, $errors];
    }

    /** Metas e prazos valem para o projeto inteiro: quem só tem um núcleo não altera. */
    private function podeRegras(int $projetoId): bool
    {
        return Permissao::has((int) Auth::id(), 'termos_fomento.editar')
            && in_array($projetoId, Escopo::projetosInteiros((int) Auth::id()), true);
    }

    private function itemDoTermo(int $id): array
    {
        Auth::requireAdminArea();
        Security::verifyCsrf();
        [$termo, $projetoId] = $this->buscarComEscopo($id);
        if (!$this->podeRegras($projetoId)) Auth::negar();
        return [$termo, $projetoId];
    }

    /** Busca o termo garantindo que o usuário logado tem acesso ao projeto dono. Encerra com 403/404 se não. */
    private function buscarComEscopo(int $id): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM termos_fomento WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $termo = $stmt->fetch();

        if (!$termo) {
            $_SESSION['flash_error'] = 'Termo de fomento não encontrado.';
            header('Location: ' . APP_URL . '/admin/projetos');
            exit;
        }
        if (!Escopo::podeAcessarProjeto(Auth::id(), (int) $termo['projeto_id'])) {
            http_response_code(403);
            require_once ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        return [$termo, (int) $termo['projeto_id']];
    }
}
