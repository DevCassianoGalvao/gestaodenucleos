<?php

require_once ROOT_PATH . '/app/helpers/Relatorio.php';
require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/Upload.php';

/** Relatórios de antes do sistema, guardados só para consulta. Não contam como enviados nem aprovados aqui. */
class RelatorioAnteriorController
{
    private const PER_PAGE = 30;

    public function index(): void
    {
        Auth::requireAuth();
        $db = Database::getInstance();
        [$projetos, $nucleos] = $this->alcance();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$w, $p] = $this->filtro($projetos, $nucleos);
        $stmt = $db->prepare("SELECT COUNT(*) FROM relatorios_anteriores r WHERE $w");
        $stmt->execute($p);
        $total = (int) $stmt->fetchColumn();
        $totalPages = (int) ceil($total / self::PER_PAGE);
        $stmt = $db->prepare("SELECT r.*, pr.nome AS projeto, n.nome AS nucleo FROM relatorios_anteriores r JOIN projetos pr ON pr.id = r.projeto_id LEFT JOIN nucleos n ON n.id = r.nucleo_id
            WHERE $w ORDER BY r.periodo_inicio DESC, r.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $stmt->execute($p);
        $lista = $stmt->fetchAll();

        // Onde pode guardar: "p12" é o projeto todo, "n34" é um núcleo.
        $destinos = [];
        foreach ($this->projetosComNucleos($projetos, $nucleos) as $pr) {
            if (Relatorio::podePreencher((int) $pr['id'], null)) $destinos["p{$pr['id']}"] = "{$pr['nome']}: projeto todo";
            foreach ($pr['nucleos'] as $n) if (Relatorio::podePreencher((int) $pr['id'], (int) $n['id'])) $destinos["n{$n['id']}"] = "{$pr['nome']}: {$n['nome']}";
        }
        $old    = $_SESSION['form_data'] ?? [];
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_data'], $_SESSION['form_errors']);
        $limite = Upload::limites()['arquivo'];
        require ROOT_PATH . '/app/views/relatorios/anteriores.php';
    }

    public function store(): void
    {
        Auth::requireAuth();
        Security::verifyCsrf();
        $db = Database::getInstance();
        [$pid, $nid] = $this->destino($db, (string) ($_POST['destino'] ?? ''));
        $titulo = mb_substr(Security::sanitize($_POST['titulo'] ?? ''), 0, 200);
        $ini    = Metas::data($_POST['periodo_inicio'] ?? '');
        $fim    = Metas::data($_POST['periodo_fim'] ?? '');
        $errors = [];
        if (!$pid || !Relatorio::podePreencher($pid, $nid)) $errors['destino'] = 'Escolha o projeto ou núcleo.';
        if (mb_strlen($titulo) < 3) $errors['titulo'] = 'Escreva um título.';
        if (!$ini || !$fim || $fim < $ini) $errors['periodo'] = 'Informe o começo e o fim do período.';
        $path = null;
        if (!$errors) {
            try {
                $path = Upload::documento($_FILES['arquivo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'relatorios_anteriores');
            } catch (RuntimeException $e) {
                $errors['arquivo'] = $e->getMessage();
            }
        }
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            $this->ir();
        }
        $db->prepare('INSERT INTO relatorios_anteriores (projeto_id, nucleo_id, titulo, periodo_inicio, periodo_fim, resumo, arquivo_path, criado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
           ->execute([$pid, $nid, $titulo, $ini, $fim, mb_substr(Security::sanitize($_POST['resumo'] ?? ''), 0, 20000) ?: null, $path, Auth::id()]);
        Security::auditLog('cadastro', 'relatorios_anteriores', $db->lastInsertId());
        $_SESSION['flash_success'] = 'Relatório guardado.';
        $this->ir();
    }

    /** Anexa ou troca o arquivo de um relatório que veio da planilha. */
    public function anexar(string $id): void
    {
        $r = $this->editavel((int) $id);
        try {
            $path = Upload::documento($_FILES['arquivo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'relatorios_anteriores');
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->ir();
        }
        Database::getInstance()->prepare('UPDATE relatorios_anteriores SET arquivo_path = ? WHERE id = ?')->execute([$path, $r['id']]);
        if ($r['arquivo_path']) Upload::delete($r['arquivo_path']);
        Security::auditLog('edicao', 'relatorios_anteriores', $r['id']);
        $_SESSION['flash_success'] = 'Arquivo anexado.';
        $this->ir();
    }

    public function excluir(string $id): void
    {
        $r = $this->editavel((int) $id);
        Database::getInstance()->prepare('DELETE FROM relatorios_anteriores WHERE id = ?')->execute([$r['id']]);
        if ($r['arquivo_path']) Upload::delete($r['arquivo_path']);
        Security::auditLog('exclusao', 'relatorios_anteriores', $r['id'], $r);
        $_SESSION['flash_success'] = 'Relatório excluído.';
        $this->ir();
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    /** [projetos inteiros, núcleos] que a pessoa pode consultar. */
    private function alcance(): array
    {
        $uid = (int) Auth::id();
        if (Operacional::pode()) return [[], array_map('intval', array_column(Operacional::nucleos(), 'id'))];
        Auth::requireAdminArea();
        Permissao::requer(['relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar']);
        return [Escopo::projetosInteiros($uid), Escopo::nucleosPermitidos($uid)];
    }

    private function filtro(array $projetos, array $nucleos): array
    {
        [$wp, $pp] = Escopo::whereIn($projetos, 'r.projeto_id');
        [$wn, $pn] = Escopo::whereIn($nucleos, 'r.nucleo_id');
        return ["((r.nucleo_id IS NULL AND $wp) OR $wn)", array_merge($pp, $pn)];
    }

    private function projetosComNucleos(array $projetos, array $nucleos): array
    {
        [$w, $p]   = Escopo::whereIn($nucleos, 'n.id');
        [$w2, $p2] = Escopo::whereIn($projetos, 'pr.id');
        $stmt = Database::getInstance()->prepare("SELECT pr.id, pr.nome, n.id AS nid, n.nome AS nnome FROM projetos pr LEFT JOIN nucleos n ON n.projeto_id = pr.id AND $w WHERE $w2 OR n.id IS NOT NULL ORDER BY pr.nome, n.nome");
        $stmt->execute(array_merge($p, $p2));
        $r = [];
        foreach ($stmt->fetchAll() as $l) {
            $r[$l['id']] ??= ['id' => $l['id'], 'nome' => $l['nome'], 'nucleos' => []];
            if ($l['nid']) $r[$l['id']]['nucleos'][] = ['id' => $l['nid'], 'nome' => $l['nnome']];
        }
        return $r;
    }

    private function destino(PDO $db, string $d): array
    {
        if (preg_match('/^p(\d+)$/', $d, $m)) return [(int) $m[1], null];
        if (!preg_match('/^n(\d+)$/', $d, $m)) return [0, null];
        $stmt = $db->prepare('SELECT projeto_id FROM nucleos WHERE id = ?');
        $stmt->execute([$m[1]]);
        return [(int) $stmt->fetchColumn(), (int) $m[1]];
    }

    private function editavel(int $id): array
    {
        Auth::requireAuth();
        Security::verifyCsrf();
        $stmt = Database::getInstance()->prepare('SELECT * FROM relatorios_anteriores WHERE id = ?');
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r || !Relatorio::podePreencher((int) $r['projeto_id'], $r['nucleo_id'] ? (int) $r['nucleo_id'] : null)) Auth::negar();
        return $r;
    }

    private function ir(): never
    {
        header('Location: ' . APP_URL . '/relatorios/anteriores');
        exit;
    }
}
