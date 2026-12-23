<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
require_once ROOT_PATH . '/app/helpers/Relatorio.php';

/** Modelos de relatório: cada projeto tem as suas seções, prazos e exigências. */
class AdminModelosController
{
    public function index(string $projetoId): void
    {
        $projeto = $this->projeto((int) $projetoId, 'projetos.visualizar');
        $stmt = Database::getInstance()->prepare("
            SELECT m.*, (SELECT COUNT(*) FROM relatorios r WHERE r.modelo_id = m.id) AS usados
            FROM relatorio_modelos m WHERE projeto_id = ? ORDER BY status, tipo, id
        ");
        $stmt->execute([$projeto['id']]);
        $modelos = $stmt->fetchAll();
        $edita   = Permissao::has((int) Auth::id(), 'projetos.editar');
        $outros  = array_filter(Relatorio::modelos(Escopo::projetosPermitidos((int) Auth::id())), fn($m) => (int) $m['projeto_id'] !== (int) $projeto['id']);
        require_once ROOT_PATH . '/app/views/admin/modelos/index.php';
    }

    public function formNovo(string $projetoId): void
    {
        $projeto = $this->projeto((int) $projetoId, 'projetos.editar');
        $base    = $_GET['base'] ?? 'mensal';
        $padroes = Relatorio::padroes();

        if (isset($padroes[$base])) {
            $modelo = $padroes[$base] + ['min_fotos_aula' => 0];
        } else {
            $modelo = $this->modelo((int) substr($base, 1), 'projetos.visualizar');
            $modelo['secoes'] = json_decode($modelo['secoes'], true);
            foreach ($modelo['secoes'] as &$s) $s['id'] = bin2hex(random_bytes(4));
            unset($s);
        }
        $termo = Metas::termoVigente((int) $projeto['id']);
        $ini   = $termo['primeiro_repasse'] ?? $termo['data_inicio'] ?? date('Y-m-01');
        $modelo = ['id' => null, 'primeiro_periodo' => $ini, 'fim_periodo' => $termo['fim_vigente'] ?? null] + $modelo;
        $this->form($projeto, $modelo, 0);
    }

    public function formEditar(string $id): void
    {
        $modelo  = $this->modelo((int) $id, 'projetos.editar');
        $projeto = $this->projeto((int) $modelo['projeto_id'], 'projetos.editar');
        $modelo['secoes'] = json_decode($modelo['secoes'], true);
        $this->form($projeto, $modelo, $this->usados((int) $id));
    }

    private function form(array $projeto, array $modelo, int $usados): void
    {
        $errors = $_SESSION['form_errors'] ?? [];
        if ($old = $_SESSION['form_data'] ?? null) $modelo = array_merge($modelo, $old);
        unset($_SESSION['form_errors'], $_SESSION['form_data']);
        require_once ROOT_PATH . '/app/views/admin/modelos/form.php';
    }

    public function store(string $projetoId): void
    {
        $projeto = $this->projeto((int) $projetoId, 'projetos.editar');
        Security::verifyCsrf();
        $d  = $this->validar(APP_URL . "/admin/projetos/{$projeto['id']}/modelos/novo?base=" . urlencode($_POST['base'] ?? 'mensal'));
        $db = Database::getInstance();
        $db->prepare("
            INSERT INTO relatorio_modelos (projeto_id, nome, tipo, periodicidade, primeiro_periodo, fim_periodo, prazo_dias, min_fotos_aula, secoes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$projeto['id'], $d['nome'], $d['tipo'], $d['periodicidade'], $d['primeiro_periodo'], $d['fim_periodo'], $d['prazo_dias'], $d['min_fotos_aula'], json_encode($d['secoes'], JSON_UNESCAPED_UNICODE)]);
        Security::auditLog('cadastro', 'relatorio_modelos', (int) $db->lastInsertId());
        $this->voltar((int) $projeto['id'], 'Modelo criado.');
    }

    public function update(string $id): void
    {
        $m = $this->modelo((int) $id, 'projetos.editar');
        Security::verifyCsrf();
        // Com relatórios abertos, trocar tipo ou período deixaria os antigos órfãos.
        if ($this->usados((int) $id)) {
            foreach (['tipo', 'periodicidade', 'primeiro_periodo'] as $k) $_POST[$k] = $m[$k];
        }
        $d = $this->validar(APP_URL . "/admin/modelos/$id/editar");
        Database::getInstance()->prepare("
            UPDATE relatorio_modelos SET nome=?, tipo=?, periodicidade=?, primeiro_periodo=?, fim_periodo=?, prazo_dias=?, min_fotos_aula=?, secoes=? WHERE id=?
        ")->execute([$d['nome'], $d['tipo'], $d['periodicidade'], $d['primeiro_periodo'], $d['fim_periodo'], $d['prazo_dias'], $d['min_fotos_aula'], json_encode($d['secoes'], JSON_UNESCAPED_UNICODE), $id]);
        Security::auditLog('edicao', 'relatorio_modelos', (int) $id);
        $this->voltar((int) $m['projeto_id'], 'Modelo atualizado. Relatórios já enviados não mudam.');
    }

    public function alternar(string $id): void
    {
        $m = $this->modelo((int) $id, 'projetos.editar');
        Security::verifyCsrf();
        $novo = $m['status'] === 'ativo' ? 'inativo' : 'ativo';
        Database::getInstance()->prepare("UPDATE relatorio_modelos SET status = ? WHERE id = ?")->execute([$novo, $id]);
        Security::auditLog('edicao', 'relatorio_modelos', (int) $id);
        $this->voltar((int) $m['projeto_id'], $novo === 'ativo' ? 'Modelo reativado.' : 'Modelo desativado. Os relatórios já feitos continuam guardados.');
    }

    // ── Internos ────────────────────────────────────────────────────────────

    private function validar(string $volta): array
    {
        $p = $_POST;
        $d = [
            'nome'             => mb_substr(Security::sanitize($p['nome'] ?? ''), 0, 150),
            'tipo'             => ($p['tipo'] ?? '') === 'consolidado' ? 'consolidado' : 'nucleo',
            'periodicidade'    => isset(Relatorio::PERIODICIDADES[$p['periodicidade'] ?? '']) ? $p['periodicidade'] : 'mensal',
            'primeiro_periodo' => Metas::data($p['primeiro_periodo'] ?? ''),
            'fim_periodo'      => Metas::data($p['fim_periodo'] ?? ''),
            'prazo_dias'       => max(0, min(365, (int) ($p['prazo_dias'] ?? 5))),
            'min_fotos_aula'   => max(0, min(20, (int) ($p['min_fotos_aula'] ?? 0))),
            'secoes'           => [],
        ];
        foreach ((array) ($p['secoes'] ?? []) as $s) {
            $tipo = $s['tipo'] ?? '';
            if (!isset(Relatorio::SECOES[$tipo])) continue;
            if (Relatorio::SECOES[$tipo][4] && $d['tipo'] !== 'consolidado') continue;
            $d['secoes'][] = [
                'id'          => preg_match('/^[a-f0-9]{8}$/', $s['id'] ?? '') ? $s['id'] : bin2hex(random_bytes(4)),
                'tipo'        => $tipo,
                'titulo'      => mb_substr(Security::sanitize($s['titulo'] ?? ''), 0, 120) ?: Relatorio::SECOES[$tipo][0],
                'obrigatorio' => !empty($s['obrigatorio']),
                'min_fotos'   => Relatorio::SECOES[$tipo][3] ? max(0, min(50, (int) ($s['min_fotos'] ?? 0))) : 0,
                'instrucao'   => mb_substr(Security::sanitize($s['instrucao'] ?? ''), 0, 500),
            ];
        }
        $errors = [];
        if ($d['nome'] === '')          $errors['nome'] = 'Dê um nome ao relatório.';
        if (!$d['primeiro_periodo'])    $errors['primeiro_periodo'] = 'Informe quando começa o primeiro período.';
        elseif ($d['fim_periodo'] && $d['fim_periodo'] < $d['primeiro_periodo']) $errors['fim_periodo'] = 'O fim não pode ser antes do início.';
        if (!$d['secoes'])              $errors['secoes'] = 'Inclua ao menos uma seção.';
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $d;
            header('Location: ' . $volta);
            exit;
        }
        return $d;
    }

    private function projeto(int $id, string $permissao): array
    {
        Auth::requireAdminArea();
        Permissao::requer($permissao);
        // Regra do projeto inteiro: quem só tem um núcleo não altera.
        if (!in_array($id, Escopo::projetosInteiros((int) Auth::id()), true)) Auth::negar();
        $stmt = Database::getInstance()->prepare("SELECT * FROM projetos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: Auth::negar();
    }

    private function modelo(int $id, string $permissao): array
    {
        $stmt = Database::getInstance()->prepare("SELECT * FROM relatorio_modelos WHERE id = ?");
        $stmt->execute([$id]);
        $m = $stmt->fetch() ?: Auth::negar();
        $this->projeto((int) $m['projeto_id'], $permissao);
        return $m;
    }

    private function usados(int $id): int
    {
        $stmt = Database::getInstance()->prepare("SELECT COUNT(*) FROM relatorios WHERE modelo_id = ?");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    private function voltar(int $projetoId, string $msg): never
    {
        $_SESSION['flash_success'] = $msg;
        header('Location: ' . APP_URL . '/admin/projetos/' . $projetoId . '/modelos');
        exit;
    }
}
