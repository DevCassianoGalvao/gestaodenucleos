<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/Prestacao.php';
require_once ROOT_PATH . '/app/helpers/Upload.php';

/** Pagamentos da equipe e demais despesas do termo, com documento e comprovante. */
class AdminDespesasController
{
    public function index(): void
    {
        $termos = $this->termos('despesas.visualizar');
        $porId  = array_column($termos, null, 'id');
        $termo  = $porId[(int) ($_GET['termo'] ?? 0)] ?? ($termos[0] ?? null);
        $edita  = Permissao::has((int) Auth::id(), 'despesas.editar');
        $db     = Database::getInstance();
        $despesas = $nucleos = $pessoas = $porCategoria = [];
        $total = 0;
        if ($termo) {
            $termo    = Metas::comAditivos($termo);
            $despesas = self::doTermo((int) $termo['id']);
            foreach ($despesas as $d) {
                $porCategoria[$d['categoria']] = ($porCategoria[$d['categoria']] ?? 0) + (float) $d['valor'];
                $total += (float) $d['valor'];
            }
            arsort($porCategoria);
            $stmt = $db->prepare("SELECT id, nome FROM nucleos WHERE projeto_id = ? ORDER BY nome");
            $stmt->execute([$termo['projeto_id']]);
            $nucleos = $stmt->fetchAll();
            $pessoas = $this->pessoas();
        }
        $limites = Upload::limites();
        $old     = $_SESSION['form_data'] ?? [];
        unset($_SESSION['form_data']);
        require_once ROOT_PATH . '/app/views/admin/despesas.php';
    }

    public function store(): void
    {
        $termo = array_column($this->termos('despesas.editar'), null, 'id')[(int) ($_POST['termo_id'] ?? 0)] ?? Auth::negar();
        Security::verifyCsrf();
        $db     = Database::getInstance();
        $t      = fn(string $k, int $max) => mb_substr(Security::sanitize($_POST[$k] ?? ''), 0, $max);
        $valor  = Metas::decimal($_POST['valor'] ?? '');
        $pessoa = array_column($this->pessoas(), null, 'id')[(int) ($_POST['usuario_id'] ?? 0)] ?? null;
        $fav    = $t('favorecido', 180) ?: ($pessoa['nome'] ?? '');
        $comp   = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_POST['competencia'] ?? '') ? $_POST['competencia'] : null;
        $nucleo = (int) ($_POST['nucleo_id'] ?? 0) ?: null;
        if ($nucleo) {
            $q = $db->prepare("SELECT 1 FROM nucleos WHERE id = ? AND projeto_id = ?");
            $q->execute([$nucleo, $termo['projeto_id']]);
            if (!$q->fetch()) $nucleo = null;
        }
        $erro = null;
        if (!isset(Prestacao::CATEGORIAS[$_POST['categoria'] ?? ''])) $erro = 'Selecione a categoria.';
        elseif ($fav === '') $erro = 'Informe quem recebeu.';
        elseif ($t('descricao', 255) === '') $erro = 'Descreva a despesa.';
        elseif (!$valor) $erro = 'Informe um valor maior que zero.';

        $arquivos = ['documento' => null, 'comprovante' => null];
        if (!$erro) {
            try {
                foreach ($arquivos as $k => $_) {
                    if (($_FILES[$k]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $arquivos[$k] = Upload::documento($_FILES[$k], 'despesas');
                }
            } catch (RuntimeException $e) {
                array_map([Upload::class, 'delete'], $arquivos);
                $erro = $e->getMessage();
            }
        }
        if ($erro) {
            $_SESSION['flash_error'] = $erro;
            $_SESSION['form_data']   = $_POST;
            $this->ir((int) $termo['id']);
        }
        $db->prepare("
            INSERT INTO despesas (termo_fomento_id, nucleo_id, usuario_id, categoria, favorecido, descricao, competencia, data_pagamento, valor, documento_tipo, documento_numero, documento_path, comprovante_path, criado_por)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $termo['id'], $nucleo, $pessoa['id'] ?? null, $_POST['categoria'], $fav, $t('descricao', 255), $comp, Metas::data($_POST['data_pagamento'] ?? ''), $valor,
            isset(Prestacao::COMPROVANTES[$_POST['documento_tipo'] ?? '']) ? $_POST['documento_tipo'] : null, $t('documento_numero', 60) ?: null, $arquivos['documento'], $arquivos['comprovante'], Auth::id(),
        ]);
        Security::auditLog('cadastro', 'despesas', (int) $db->lastInsertId());
        $_SESSION['flash_success'] = 'Pagamento lançado.';
        $this->ir((int) $termo['id']);
    }

    public function excluir(string $id): void
    {
        $termos = array_column($this->termos('despesas.editar'), null, 'id');
        Security::verifyCsrf();
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM despesas WHERE id = ?");
        $stmt->execute([(int) $id]);
        $d = $stmt->fetch();
        if (!$d || !isset($termos[$d['termo_fomento_id']])) Auth::negar();
        $db->prepare("DELETE FROM despesas WHERE id = ?")->execute([$d['id']]);
        Upload::delete($d['documento_path']);
        Upload::delete($d['comprovante_path']);
        Security::auditLog('exclusao', 'despesas', (int) $d['id'], $d);
        $_SESSION['flash_success'] = 'Lançamento excluído.';
        $this->ir((int) $d['termo_fomento_id']);
    }

    public function exportar(): void
    {
        $termo = array_column($this->termos('despesas.visualizar'), null, 'id')[(int) ($_GET['termo'] ?? 0)] ?? Auth::negar();
        Security::auditLog('exportacao', 'despesas', (int) $termo['id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="pagamentos-termo-' . $termo['id'] . '.csv"');
        echo Prestacao::csv(self::planilha(self::doTermo((int) $termo['id'])));
    }

    /** Usados também pelo pacote da prestação de contas. */
    public static function doTermo(int $termoId, ?string $inicio = null, ?string $fim = null): array
    {
        $w = 'd.termo_fomento_id = ?';
        $p = [$termoId];
        if ($inicio) { $w .= ' AND COALESCE(d.data_pagamento, DATE(d.criado_em)) BETWEEN ? AND ?'; array_push($p, $inicio, $fim); }
        $stmt = Database::getInstance()->prepare("SELECT d.*, n.nome AS nucleo FROM despesas d LEFT JOIN nucleos n ON n.id = d.nucleo_id WHERE $w ORDER BY d.data_pagamento IS NULL DESC, d.data_pagamento DESC, d.id DESC");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public static function planilha(array $despesas): array
    {
        $l = [['Data do pagamento', 'Competência', 'Categoria', 'Favorecido', 'Descrição', 'Núcleo', 'Valor', 'Documento', 'Número', 'Documento anexado', 'Comprovante anexado']];
        foreach ($despesas as $d) {
            $l[] = [
                $d['data_pagamento'] ? date('d/m/Y', strtotime($d['data_pagamento'])) : 'Não pago', $d['competencia'], Prestacao::CATEGORIAS[$d['categoria']] ?? $d['categoria'], $d['favorecido'], $d['descricao'], $d['nucleo'],
                number_format((float) $d['valor'], 2, ',', ''), Prestacao::COMPROVANTES[$d['documento_tipo']] ?? '', $d['documento_numero'], $d['documento_path'] ? 'Sim' : 'Não', $d['comprovante_path'] ? 'Sim' : 'Não',
            ];
        }
        return $l;
    }

    private function termos(string $permissao): array
    {
        Auth::requireAdminArea();
        Permissao::requer($permissao);
        [$w, $p] = Escopo::whereIn(Escopo::projetosInteiros((int) Auth::id()), 't.projeto_id');
        $stmt = Database::getInstance()->prepare("SELECT t.*, pr.nome AS projeto FROM termos_fomento t JOIN projetos pr ON pr.id = t.projeto_id WHERE $w ORDER BY t.status = 'ativo' DESC, pr.nome, t.id DESC");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private function pessoas(): array
    {
        [$w, $p] = Escopo::filtroPessoas((int) Auth::id());
        $stmt = Database::getInstance()->prepare("SELECT u.id, u.nome FROM usuarios u WHERE u.perfil IN ('professor','gestor') AND $w ORDER BY u.nome");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private function ir(int $termoId): never
    {
        header('Location: ' . APP_URL . '/admin/despesas?termo=' . $termoId);
        exit;
    }
}
