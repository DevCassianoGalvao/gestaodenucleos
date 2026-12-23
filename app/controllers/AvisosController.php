<?php

require_once ROOT_PATH . '/app/helpers/Avisos.php';
require_once ROOT_PATH . '/app/helpers/Cronograma.php';
require_once ROOT_PATH . '/app/helpers/Metas.php';

/** Avisos da coordenação e feriados. */
class AvisosController
{
    // ── Avisos ────────────────────────────────────────────────────────────────

    public function index(): void
    {
        $uid = $this->entrar('avisos.editar');
        [$w, $p] = $this->filtro($uid);
        $stmt = Database::getInstance()->prepare("
            SELECT x.*, u.nome AS autor, pr.nome AS projeto, n.nome AS nucleo
            FROM avisos x LEFT JOIN usuarios u ON u.id = x.criado_por LEFT JOIN projetos pr ON pr.id = x.projeto_id LEFT JOIN nucleos n ON n.id = x.nucleo_id
            WHERE $w ORDER BY x.ate >= CURDATE() DESC, x.id DESC LIMIT 40");
        $stmt->execute($p);
        $avisos = $stmt->fetchAll();
        foreach ($avisos as &$a) $a['equipe'] = $this->leitores($a);
        unset($a);
        $destinos = Escopo::destinos($uid);
        [$errors, $antigo] = $this->antigo();
        require_once ROOT_PATH . '/app/views/admin/avisos.php';
    }

    public function store(): void
    {
        $uid = $this->entrar('avisos.editar');
        Security::verifyCsrf();
        $titulo  = mb_substr(Security::sanitize($_POST['titulo'] ?? ''), 0, 120);
        $texto   = mb_substr(Security::sanitize($_POST['texto'] ?? ''), 0, 3000);
        $ate     = Metas::data($_POST['ate'] ?? '');
        $destino = Escopo::destino($uid, (string) ($_POST['destino'] ?? '-'));
        $e = [];
        if ($titulo === '') $e['titulo'] = 'Escreva um título.';
        if ($texto === '')  $e['texto'] = 'Escreva o aviso.';
        if (!$ate || $ate < date('Y-m-d')) $e['ate'] = 'Escolha uma data de hoje em diante.';
        if (!$destino) $e['destino'] = 'Escolha quem vai receber.';
        if ($e) $this->voltar('/admin/avisos', $e);

        $db = Database::getInstance();
        $db->prepare('INSERT INTO avisos (titulo, texto, projeto_id, nucleo_id, para_alunos, ate, criado_por) VALUES (?, ?, ?, ?, ?, ?, ?)')
           ->execute([$titulo, $texto, $destino[0], $destino[1], empty($_POST['para_alunos']) ? 0 : 1, $ate, $uid]);
        Security::auditLog('cadastro', 'avisos', (int) $db->lastInsertId());
        $this->ir('/admin/avisos', 'Aviso publicado. Ele já aparece na tela inicial de quem vai receber.');
    }

    public function excluir(string $id): void
    {
        $uid = $this->entrar('avisos.editar');
        Security::verifyCsrf();
        $a = $this->meu('avisos', (int) $id, $uid);
        Database::getInstance()->prepare('DELETE FROM avisos WHERE id = ?')->execute([$a['id']]);
        Security::auditLog('exclusao', 'avisos', (int) $a['id'], $a);
        $this->ir('/admin/avisos', 'Aviso apagado.');
    }

    /** "Entendi": some da tela inicial de quem leu. */
    public function lido(string $id): void
    {
        Auth::requireAuth();
        Security::verifyCsrf();
        $uid = (int) Auth::id();
        if (in_array((int) $id, array_map('intval', array_column(Avisos::doUsuario($uid), 'id')), true)) {
            Database::getInstance()->prepare('INSERT IGNORE INTO aviso_leituras (aviso_id, usuario_id) VALUES (?, ?)')->execute([(int) $id, $uid]);
        }
        header('Location: ' . Auth::dashboardUrl());
        exit;
    }

    // ── Feriados ──────────────────────────────────────────────────────────────

    public function feriados(): void
    {
        $uid = $this->entrar('aulas.cancelar');
        $db  = Database::getInstance();
        [$w, $p] = $this->filtro($uid);
        $stmt = $db->prepare("
            SELECT x.*, pr.nome AS projeto, n.nome AS nucleo, (SELECT COUNT(*) FROM aulas_previstas ap WHERE ap.feriado_id = x.id) AS aulas
            FROM feriados x LEFT JOIN projetos pr ON pr.id = x.projeto_id LEFT JOIN nucleos n ON n.id = x.nucleo_id
            WHERE $w AND x.data >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) ORDER BY x.data, x.id");
        $stmt->execute($p);
        $feriados  = $stmt->fetchAll();
        $destinos  = Escopo::destinos($uid);
        $nacionais = array_diff_key(Avisos::nacionais(), array_flip(array_column($feriados, 'data')));
        [$errors, $antigo] = $this->antigo();
        require_once ROOT_PATH . '/app/views/admin/feriados.php';
    }

    public function storeFeriados(): void
    {
        $uid = $this->entrar('aulas.cancelar');
        Security::verifyCsrf();
        $destino = Escopo::destino($uid, (string) ($_POST['destino'] ?? '-'));
        $novos = array_intersect_key(Avisos::nacionais(), array_flip(array_map('strval', (array) ($_POST['nacionais'] ?? []))));
        $e = [];
        if (!$destino) $e['destino'] = 'Escolha quais núcleos não terão aula.';
        $nome = mb_substr(Security::sanitize($_POST['nome'] ?? ''), 0, 120);
        if ($nome !== '' || ($_POST['data'] ?? '') !== '') {
            $data = Metas::data($_POST['data'] ?? '');
            if (!$data) $e['data'] = 'Informe a data.';
            elseif ($data < date('Y-m-d', strtotime('-30 days')) || $data > date('Y-m-d', strtotime('+2 years'))) $e['data'] = 'Use uma data entre 30 dias atrás e 2 anos à frente.';
            if ($nome === '') $e['nome'] = 'Escreva o nome do feriado.';
            if (!$e) $novos[$data] = $nome;
        } elseif (!$novos) {
            $e['data'] = 'Informe a data ou marque um feriado da lista.';
        }
        if ($e) $this->voltar('/admin/feriados', $e);

        $db = Database::getInstance();
        Cronograma::atualizarPendencias($db); // aula já dada não pode ser cancelada por engano
        $aulas = $criados = 0;
        $db->beginTransaction();
        foreach ($novos as $data => $nome) {
            $existe = $db->prepare('SELECT 1 FROM feriados WHERE data = ? AND projeto_id <=> ? AND nucleo_id <=> ?');
            $existe->execute([$data, ...$destino]);
            if ($existe->fetch()) continue;
            $db->prepare('INSERT INTO feriados (data, nome, projeto_id, nucleo_id, criado_por) VALUES (?, ?, ?, ?, ?)')->execute([$data, $nome, ...$destino, $uid]);
            $id = (int) $db->lastInsertId();
            $criados++;
            $aulas += Cronograma::aplicarFeriado($db, $id);
        }
        $db->commit();
        Security::auditLog('cadastro', 'feriados', null, ['criados' => $criados, 'aulas_canceladas' => $aulas]);
        $this->ir('/admin/feriados', $criados
            ? Texto::qtd($criados, 'feriado registrado', 'feriados registrados') . '. ' . ($aulas ? Texto::qtd($aulas, 'aula cancelada', 'aulas canceladas') . ' agora; as próximas já nascem canceladas.' : 'As aulas desses dias já nascem canceladas.')
            : 'Esse feriado já estava registrado.');
    }

    public function excluirFeriado(string $id): void
    {
        $uid = $this->entrar('aulas.cancelar');
        Security::verifyCsrf();
        $f = $this->meu('feriados', (int) $id, $uid);
        $db = Database::getInstance();
        $db->beginTransaction();
        $n = Cronograma::retirarFeriado($db, $f);
        $db->commit();
        Security::auditLog('exclusao', 'feriados', (int) $f['id'], $f);
        $this->ir('/admin/feriados', 'Feriado retirado.' . ($n ? ' ' . Texto::qtd($n, 'aula voltou', 'aulas voltaram') . ' para o cronograma.' : ''));
    }

    // ── Apoio ─────────────────────────────────────────────────────────────────

    private function entrar(string $perm): int
    {
        Auth::requireAdminArea();
        Permissao::requer($perm);
        return (int) Auth::id();
    }

    /** O que aparece na lista: tudo que alcança algum núcleo da pessoa. */
    private function filtro(int $uid): array
    {
        if (Escopo::isSuperAdmin($uid)) return ['1 = 1', []];
        [$n, $pn] = Escopo::whereIn(Escopo::nucleosPermitidos($uid), 'x.nucleo_id');
        [$p, $pp] = Escopo::whereIn(Escopo::projetosPermitidos($uid), 'x.projeto_id');
        return ["($n OR $p OR (x.nucleo_id IS NULL AND x.projeto_id IS NULL))", [...$pn, ...$pp]];
    }

    /** Só apaga quem poderia ter criado com o mesmo alcance. */
    public static function podeApagar(array $x, array $destinos): bool
    {
        return isset($destinos[$x['nucleo_id'] ? 'n:' . $x['nucleo_id'] : ($x['projeto_id'] ? 'p:' . $x['projeto_id'] : 'todos')]);
    }

    private function meu(string $tabela, int $id, int $uid): array
    {
        $stmt = Database::getInstance()->prepare("SELECT * FROM $tabela WHERE id = ?");
        $stmt->execute([$id]);
        $x = $stmt->fetch();
        if (!$x || !self::podeApagar($x, Escopo::destinos($uid))) Auth::negar();
        return $x;
    }

    /** Professores que recebem o aviso e se já leram. */
    private function leitores(array $a): array
    {
        $w = $a['nucleo_id'] ? 'n.id = ?' : ($a['projeto_id'] ? 'n.projeto_id = ?' : '1 = 1');
        $stmt = Database::getInstance()->prepare("
            SELECT u.nome, MAX(l.lido_em) AS lido_em FROM usuarios u
            JOIN nucleo_professores np ON np.usuario_id = u.id JOIN nucleos n ON n.id = np.nucleo_id AND n.status = 'ativo'
            LEFT JOIN aviso_leituras l ON l.usuario_id = u.id AND l.aviso_id = ?
            WHERE u.status = 'ativo' AND u.perfil = 'professor' AND $w GROUP BY u.id, u.nome ORDER BY u.nome");
        $stmt->execute(array_values(array_filter([$a['id'], $a['nucleo_id'] ?: $a['projeto_id']], fn($v) => $v !== null)));
        return $stmt->fetchAll();
    }

    private function antigo(): array
    {
        $r = [$_SESSION['form_errors'] ?? [], $_SESSION['form_data'] ?? []];
        unset($_SESSION['form_errors'], $_SESSION['form_data']);
        return $r;
    }

    private function voltar(string $rota, array $erros): never
    {
        $_SESSION['form_errors'] = $erros;
        $_SESSION['form_data']   = $_POST;
        header('Location: ' . APP_URL . $rota);
        exit;
    }

    private function ir(string $rota, string $msg): never
    {
        $_SESSION['flash_success'] = $msg;
        header('Location: ' . APP_URL . $rota);
        exit;
    }
}
