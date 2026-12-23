<?php

require_once ROOT_PATH . '/app/helpers/Aluno.php';
require_once ROOT_PATH . '/app/helpers/Metas.php';

/** Acompanhamento dos alunos: professor, monitor e gestão, cada um nos seus núcleos. */
class AlunosController
{
    private const PER_PAGE = 30;

    // ── Lista (monitor e gestão; o professor tem a tela dele) ─────────────────

    public function index(): void
    {
        if (Auth::perfil() === 'professor') $this->ir('/professor/alunos');
        $nucleos  = Aluno::nucleos();
        $nucleoId = (int) ($_GET['nucleo'] ?? 0);
        $q        = Security::sanitize($_GET['q'] ?? '');
        $status   = in_array($_GET['status'] ?? '', ['ativo', 'espera', 'inativo', 'ficha'], true) ? $_GET['status'] : 'ativo';
        $page     = max(1, (int) ($_GET['page'] ?? 1));

        [$w, $p] = Escopo::whereIn(isset($nucleos[$nucleoId]) ? [$nucleoId] : array_keys($nucleos), 'a.nucleo_id');
        $w .= $status === 'ficha' ? " AND a.status = 'ativo' AND " . Aluno::SQL_INCOMPLETA : ' AND a.status = ?';
        if ($status !== 'ficha') $p[] = $status;
        if ($q !== '') { $w .= ' AND (a.nome LIKE ? OR a.responsavel_nome LIKE ?)'; array_push($p, "%$q%", "%$q%"); }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM alunos a WHERE $w");
        $stmt->execute($p);
        $total = (int) $stmt->fetchColumn();
        $totalPages = (int) ceil($total / self::PER_PAGE);
        $stmt = $db->prepare("SELECT a.* FROM alunos a WHERE $w ORDER BY " . ($status === 'espera' ? 'a.espera_desde, ' : '') . 'a.nome LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $stmt->execute($p);
        $alunos = $stmt->fetchAll();
        require_once ROOT_PATH . '/app/views/alunos/index.php';
    }

    // ── Ficha ─────────────────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $aluno = Aluno::buscar((int) $id);
        $db    = Database::getInstance();
        $stmt  = $db->prepare('
            SELECT COUNT(*) AS aulas, COALESCE(SUM(cp.presente), 0) AS presencas, MAX(IF(cp.presente = 1, c.data_aula, NULL)) AS ultima
            FROM chamada_presencas cp JOIN chamadas c ON c.id = cp.chamada_id WHERE cp.aluno_id = ? AND c.nucleo_id = ?');
        $stmt->execute([$aluno['id'], $aluno['nucleo_id']]);
        $freq = $stmt->fetch();
        $stmt = $db->prepare('SELECT x.*, u.nome AS por FROM aluno_contatos x LEFT JOIN usuarios u ON u.id = x.usuario_id WHERE x.aluno_id = ? ORDER BY x.id DESC LIMIT 20');
        $stmt->execute([$aluno['id']]);
        $contatos = $stmt->fetchAll();
        $stmt = $db->prepare('SELECT nome FROM usuarios WHERE id = ?');
        $stmt->execute([$aluno['autoriza_imagem_por']]);
        $autorizouPor = $stmt->fetchColumn() ?: null;
        $podeEditar = Auth::perfil() === 'professor';
        $podeAtivar = Operacional::pode() || Permissao::has((int) Auth::id(), 'alunos.editar');
        require_once ROOT_PATH . '/app/views/alunos/ficha.php';
    }

    /** Chama da lista de espera ou reativa quem saiu, se houver vaga. */
    public function ativar(string $id): void
    {
        $aluno = Aluno::buscar((int) $id, 'alunos.editar');
        Security::verifyCsrf();
        $db = Database::getInstance();
        $db->beginTransaction();
        $v = Aluno::vagas($db, (int) $aluno['nucleo_id'], true);
        $cheio = $v['livres'] === 0;
        // A inscrição de quem estava na espera conta a partir de hoje (é o que vai nos relatórios).
        if (!$cheio) $db->prepare("UPDATE alunos SET criado_em = IF(status = 'espera', NOW(), criado_em), status = 'ativo', espera_desde = NULL WHERE id = ? AND status <> 'ativo'")->execute([$aluno['id']]);
        $db->commit();
        if ($cheio) {
            $_SESSION['flash_error'] = "O núcleo está com as {$v['vagas']} vagas ocupadas. Inative quem saiu ou peça à coordenação para aumentar as vagas.";
        } else {
            Security::auditLog('ativacao', 'alunos', (int) $aluno['id'], ['status' => $aluno['status'], 'criado_em' => $aluno['criado_em']], ['status' => 'ativo']);
            $_SESSION['flash_success'] = $aluno['nome'] . ' agora está na turma e já aparece na chamada.';
        }
        $this->ir('/alunos/' . $aluno['id']);
    }

    // ── Alunos faltando ───────────────────────────────────────────────────────

    public function faltando(): void
    {
        $nucleos  = Aluno::nucleos();
        $nucleoId = (int) ($_GET['nucleo'] ?? 0);
        $lista    = Aluno::faltando(Database::getInstance(), isset($nucleos[$nucleoId]) ? [$nucleoId] : array_keys($nucleos));
        $abertos  = array_filter($lista, fn($a) => !$a['falado']);
        $falados  = array_filter($lista, fn($a) => $a['falado']);
        require_once ROOT_PATH . '/app/views/alunos/faltando.php';
    }

    public function contato(string $id): void
    {
        $aluno = Aluno::buscar((int) $id);
        Security::verifyCsrf();
        $obs = mb_substr(Security::sanitize($_POST['observacao'] ?? ''), 0, 500);
        $db  = Database::getInstance();
        $db->prepare('INSERT INTO aluno_contatos (aluno_id, usuario_id, observacao) VALUES (?, ?, ?)')->execute([$aluno['id'], Auth::id(), $obs ?: null]);
        Security::auditLog('cadastro', 'aluno_contatos', (int) $db->lastInsertId());
        $_SESSION['flash_success'] = 'Conversa sobre ' . $aluno['nome'] . ' anotada.';
        $this->ir('/alunos/faltando' . ((int) ($_POST['nucleo'] ?? 0) ? '?nucleo=' . (int) $_POST['nucleo'] : ''));
    }

    // ── Certificados e declarações ────────────────────────────────────────────

    public function certificados(): void
    {
        $nucleos = Aluno::nucleos();
        $um      = (int) ($_GET['aluno'] ?? 0);
        $nucleo  = $nucleos[(int) ($_GET['nucleo'] ?? 0)] ?? (reset($nucleos) ?: null);
        $inicio  = Metas::data($_GET['inicio'] ?? '') ?? date('Y-01-01');
        $fim     = Metas::data($_GET['fim'] ?? '') ?? date('Y-m-d');
        if ($fim < $inicio) [$inicio, $fim] = [$fim, $inicio];
        $alunos  = $nucleo ? $this->participacao((int) $nucleo['id'], $inicio, $fim) : [];
        require_once ROOT_PATH . '/app/views/alunos/certificados.php';
    }

    public function certificadosPdf(): void
    {
        $nucleo = Aluno::nucleos()[(int) ($_POST['nucleo'] ?? 0)] ?? Auth::negar();
        Security::verifyCsrf();
        $tipo   = ($_POST['tipo'] ?? '') === 'declaracao' ? 'declaracao' : 'certificado';
        $inicio = Metas::data($_POST['inicio'] ?? '');
        $fim    = Metas::data($_POST['fim'] ?? '');
        $volta  = '/certificados?' . http_build_query(['nucleo' => $nucleo['id'], 'inicio' => $inicio, 'fim' => $fim]);
        $marcados = array_flip(array_map('intval', (array) ($_POST['alunos'] ?? [])));
        $alunos = $inicio && $fim ? array_filter($this->participacao((int) $nucleo['id'], $inicio, $fim), fn($a) => isset($marcados[$a['id']]) && $a['presencas'] > 0) : [];
        if (!$alunos) {
            $_SESSION['flash_error'] = 'Marque ao menos um aluno que tenha vindo a alguma aula no período.';
            $this->ir($volta);
        }
        require_once ROOT_PATH . '/app/helpers/CertificadoPdf.php';
        $pdf = CertificadoPdf::criar($tipo, $nucleo, $alunos, $inicio, $fim,
            mb_substr(Security::sanitize($_POST['assina'] ?? ''), 0, 80), mb_substr(Security::sanitize($_POST['cargo'] ?? ''), 0, 80));
        Security::auditLog('emissao', $tipo === 'certificado' ? 'certificados' : 'declaracoes', (int) $nucleo['id'], null, ['alunos' => array_values(array_column($alunos, 'id')), 'inicio' => $inicio, 'fim' => $fim]);

        $nome = ($tipo === 'certificado' ? 'certificado' : 'declaracao') . '-' . (count($alunos) === 1 ? reset($alunos)['nome'] : $nucleo['nome']);
        $nome = trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome)), '-');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nome . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    /** Presença de cada aluno no período. Horas só quando todas as aulas em que ele veio têm horário. */
    private function participacao(int $nucleoId, string $inicio, string $fim): array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT a.id, a.nome, a.data_nascimento, a.status, COUNT(*) AS aulas, SUM(cp.presente) AS presencas,
                   IF(SUM(cp.presente = 1 AND ap.id IS NULL) > 0, NULL, SUM(IF(cp.presente = 1, TIMESTAMPDIFF(MINUTE, TIMESTAMP(ap.data, ap.horario_inicio), TIMESTAMP(ap.data, ap.horario_fim)), 0)) / 60) AS horas
            FROM alunos a JOIN chamada_presencas cp ON cp.aluno_id = a.id JOIN chamadas c ON c.id = cp.chamada_id
            LEFT JOIN (SELECT chamada_id, MIN(id) AS id FROM aulas_previstas WHERE chamada_id IS NOT NULL GROUP BY chamada_id) k ON k.chamada_id = c.id
            LEFT JOIN aulas_previstas ap ON ap.id = k.id
            WHERE a.nucleo_id = ? AND c.nucleo_id = a.nucleo_id AND c.data_aula BETWEEN ? AND ?
            GROUP BY a.id ORDER BY a.nome");
        $stmt->execute([$nucleoId, $inicio, $fim]);
        return $stmt->fetchAll();
    }

    private function ir(string $rota): never
    {
        header('Location: ' . APP_URL . $rota);
        exit;
    }
}
