<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
require_once ROOT_PATH . '/app/helpers/Upload.php';

/**
 * Lançamento de aulas antigas, dadas antes de o sistema existir. Só entra aula
 * com foto e origem da comprovação; o registro guarda quem lançou e quando, e
 * aparece marcado como lançado depois. Dia sem prova fica como lacuna.
 */
class AdminHistoricoController
{
    public function index(): void
    {
        $nucleos = $this->nucleos();
        $db      = Database::getInstance();
        $porId   = array_column($nucleos, null, 'id');
        $nucleo  = $porId[(int) ($_GET['nucleo'] ?? 0)] ?? ($nucleos[0] ?? null);
        $mes     = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['mes'] ?? '') && $_GET['mes'] <= date('Y-m') ? $_GET['mes'] : date('Y-m', strtotime('first day of last month'));
        $old     = $_SESSION['form_data'] ?? [];
        $errors  = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_data'], $_SESSION['form_errors']);

        $lacunas = $aulas = $alunos = $professores = [];
        if ($nucleo) {
            $ini  = "$mes-01";
            $fim  = min(date('Y-m-t', strtotime($ini)), date('Y-m-d', strtotime('-1 day')));
            $lacunas = $fim >= $ini ? RelatorioDados::lacunas($db, (int) $nucleo['id'], $ini, $fim) : [];
            $stmt = $db->prepare("
                SELECT ap.id, ap.data, ap.horario_inicio, ap.horario_fim, ap.status, ap.lancamento_historico, u.nome AS professor, ap.chamada_id,
                       a.fonte_historico, a.criado_em, r.nome AS lancado_por,
                       (SELECT COUNT(*) FROM atividade_evidencias e WHERE e.atividade_id = a.id) AS fotos
                FROM aulas_previstas ap JOIN usuarios u ON u.id = ap.professor_id
                LEFT JOIN atividades a ON a.aula_prevista_id = ap.id AND a.fonte_historico IS NOT NULL
                LEFT JOIN usuarios r ON r.id = a.registrado_por
                WHERE ap.nucleo_id = ? AND ap.data BETWEEN ? AND ? ORDER BY ap.data, ap.horario_inicio
            ");
            $stmt->execute([$nucleo['id'], $ini, $fim]);
            $aulas = $stmt->fetchAll();
            $stmt = $db->prepare("SELECT id, nome, status FROM alunos WHERE nucleo_id = ? ORDER BY nome");
            $stmt->execute([$nucleo['id']]);
            $alunos = $stmt->fetchAll();
            $professores = $this->professores((int) $nucleo['id']);
        }
        $limites = Upload::limites();
        require_once ROOT_PATH . '/app/views/admin/historico.php';
    }

    public function store(): void
    {
        $porId = array_column($this->nucleos(), null, 'id');
        Security::verifyCsrf();
        $nucleo = $porId[(int) ($_POST['nucleo_id'] ?? 0)] ?? Auth::negar();
        $nid    = (int) $nucleo['id'];
        $db     = Database::getInstance();

        $data   = Metas::data($_POST['data'] ?? '');
        $ini    = $_POST['horario_inicio'] ?? '';
        $fim    = $_POST['horario_fim'] ?? '';
        $prof   = (int) ($_POST['professor_id'] ?? 0);
        $desc   = Security::sanitize($_POST['descricao'] ?? '');
        $fonte  = mb_substr(Security::sanitize($_POST['fonte'] ?? ''), 0, 255);
        $hora   = '/^([01]\d|2[0-3]):[0-5]\d$/';
        $errors = [];
        if (!$data || $data >= date('Y-m-d')) $errors['data'] = 'Informe uma data anterior a hoje.';
        if (!preg_match($hora, $ini) || !preg_match($hora, $fim) || $fim <= $ini) $errors['horario'] = 'Informe início e fim, com o fim depois do início.';
        if (!in_array($prof, array_map('intval', array_column($this->professores($nid), 'id')), true)) $errors['professor_id'] = 'Selecione quem deu a aula.';
        if (mb_strlen($desc) < 5)  $errors['descricao'] = 'Descreva o que foi feito na aula.';
        if (mb_strlen($fonte) < 5) $errors['fonte'] = 'Diga de onde vem a comprovação.';

        $existente = null;
        if (!$errors) {
            if ($this->relatorioFechado($db, $nid, $data)) {
                $errors['data'] = 'O relatório desse período já foi enviado ou aprovado. Para incluir a aula, ele precisa ser devolvido.';
            }
            $stmt = $db->prepare("SELECT * FROM aulas_previstas WHERE nucleo_id = ? AND data = ? AND horario_inicio < ? AND horario_fim > ? ORDER BY horario_inicio = ? DESC LIMIT 1");
            $stmt->execute([$nid, $data, "$fim:00", "$ini:00", "$ini:00"]);
            $existente = $stmt->fetch() ?: null;
            if ($existente && ($existente['status'] === 'realizada' || $existente['chamada_id'])) $errors['data'] = 'Já existe aula registrada nesse dia e horário.';
        }

        // Presença: só entra na lista quem foi marcado. Sem lista, fica sem lista.
        $validos = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ?");
        $validos->execute([$nid]);
        $validos   = array_map('intval', $validos->fetchAll(PDO::FETCH_COLUMN));
        $presencas = [];
        foreach ((array) ($_POST['presenca'] ?? []) as $aid => $v) {
            if (in_array((int) $aid, $validos, true) && in_array($v, ['0', '1'], true)) $presencas[(int) $aid] = (int) $v;
        }
        $novos = array_filter(array_unique(array_map(fn($l) => mb_substr(Security::sanitize($l), 0, 150), preg_split('/\R/', (string) ($_POST['novos'] ?? '')))), fn($n) => mb_strlen($n) >= 3);

        $fotos = [];
        if (!$errors) {
            try {
                $fotos = Upload::evidencias($_FILES['fotos'] ?? null);
                if (!$fotos) $errors['fotos'] = 'Envie ao menos uma foto da aula ou da lista assinada. Aula sem comprovação não é lançada.';
            } catch (RuntimeException $e) {
                $errors['fotos'] = $e->getMessage();
            }
        }
        if ($errors) $this->voltar($nid, substr((string) $data, 0, 7), $errors);

        $db->beginTransaction();
        try {
            foreach ($novos as $nome) {
                $q = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ? AND nome = ? LIMIT 1");
                $q->execute([$nid, $nome]);
                $aid = (int) $q->fetchColumn();
                if (!$aid) {
                    $db->prepare("INSERT INTO alunos (nucleo_id, nome, status) VALUES (?, ?, 'inativo')")->execute([$nid, $nome]);
                    $aid = (int) $db->lastInsertId();
                }
                $presencas[$aid] = 1;
            }

            $chamadaId = null;
            if ($presencas) {
                $db->prepare("INSERT INTO chamadas (nucleo_id, professor_id, registrado_por, data_aula, registrado_retroativamente) VALUES (?, ?, ?, ?, 1)")
                   ->execute([$nid, $prof, Auth::id(), $data]);
                $chamadaId = (int) $db->lastInsertId();
                $ins = $db->prepare("INSERT INTO chamada_presencas (chamada_id, aluno_id, presente) VALUES (?, ?, ?)");
                foreach ($presencas as $aid => $v) $ins->execute([$chamadaId, $aid, $v]);
            }

            if ($existente) {
                $db->prepare("UPDATE aulas_previstas SET status='realizada', professor_id=?, horario_inicio=?, horario_fim=?, chamada_id=?, lancamento_historico=1 WHERE id=?")
                   ->execute([$prof, "$ini:00", "$fim:00", $chamadaId, $existente['id']]);
                $aulaId = (int) $existente['id'];
            } else {
                $db->prepare("INSERT INTO aulas_previstas (professor_id, nucleo_id, data, horario_inicio, horario_fim, status, lancamento_historico, chamada_id) VALUES (?, ?, ?, ?, ?, 'realizada', 1, ?)")
                   ->execute([$prof, $nid, $data, "$ini:00", "$fim:00", $chamadaId]);
                $aulaId = (int) $db->lastInsertId();
            }

            $db->prepare("
                INSERT INTO atividades (nucleo_id, professor_id, registrado_por, aula_prevista_id, chamada_id, data, horario, descricao, fonte_historico, status, registrado_retroativamente)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'concluida', 1)
            ")->execute([$nid, $prof, Auth::id(), $aulaId, $chamadaId, $data, "$ini:00", $desc, $fonte]);
            $ativId = (int) $db->lastInsertId();
            $ev = $db->prepare("INSERT INTO atividade_evidencias (atividade_id, tipo, arquivo_path, arquivo_original, enviado_por) VALUES (?, 'foto', ?, ?, ?)");
            foreach ($fotos as $f) $ev->execute([$ativId, $f['path'], $f['original'], Auth::id()]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            Upload::apagarEvidencias($fotos);
            error_log('[Historico] ' . $e->getMessage());
            $this->voltar($nid, substr($data, 0, 7), ['_geral' => 'Erro ao salvar. Tente novamente.']);
        }
        Security::auditLog('lancamento_historico', 'aulas_previstas', $aulaId);
        $_SESSION['flash_success'] = 'Aula de ' . date('d/m/Y', strtotime($data)) . ' lançada.';
        $this->ir($nid, substr($data, 0, 7));
    }

    /** Desfaz um lançamento histórico feito por engano. Nunca apaga aula registrada no dia. */
    public function excluir(string $id): void
    {
        $porId = array_column($this->nucleos(), null, 'id');
        Security::verifyCsrf();
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM aulas_previstas WHERE id = ? AND lancamento_historico = 1");
        $stmt->execute([(int) $id]);
        $aula = $stmt->fetch();
        if (!$aula || !isset($porId[$aula['nucleo_id']])) Auth::negar();
        if ($this->relatorioFechado($db, (int) $aula['nucleo_id'], $aula['data'])) {
            $_SESSION['flash_error'] = 'Essa aula está em um relatório já enviado ou aprovado.';
            $this->ir((int) $aula['nucleo_id'], substr($aula['data'], 0, 7));
        }

        $stmt = $db->prepare("SELECT e.id, e.arquivo_path AS path, e.arquivo_original AS original FROM atividade_evidencias e JOIN atividades a ON a.id = e.atividade_id WHERE a.aula_prevista_id = ? AND a.fonte_historico IS NOT NULL");
        $stmt->execute([$aula['id']]);
        $fotos = $stmt->fetchAll();
        $db->beginTransaction();
        try {
            foreach ($fotos as $f) {
                $db->prepare("DELETE FROM relatorio_fotos WHERE evidencia_id = ?")->execute([$f['id']]);
                $db->prepare("DELETE FROM atividade_evidencias WHERE id = ?")->execute([$f['id']]);
            }
            $db->prepare("DELETE FROM atividades WHERE aula_prevista_id = ? AND fonte_historico IS NOT NULL")->execute([$aula['id']]);
            if ($aula['cronograma_id']) {
                $db->prepare("UPDATE aulas_previstas SET lancamento_historico = 0, chamada_id = NULL,
                    status = IF(EXISTS (SELECT 1 FROM justificativas_ausencia j WHERE j.aula_prevista_id = aulas_previstas.id), 'justificada', 'prevista') WHERE id = ?")->execute([$aula['id']]);
            } else {
                $db->prepare("DELETE FROM aulas_previstas WHERE id = ?")->execute([$aula['id']]);
            }
            if ($aula['chamada_id']) $db->prepare("DELETE FROM chamadas WHERE id = ?")->execute([$aula['chamada_id']]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            error_log('[Historico] ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Não foi possível excluir: há registros ligados a esta aula.';
            $this->ir((int) $aula['nucleo_id'], substr($aula['data'], 0, 7));
        }
        Upload::apagarEvidencias($fotos);
        Security::auditLog('exclusao', 'aulas_previstas', (int) $aula['id'], $aula);
        $_SESSION['flash_success'] = 'Lançamento excluído.';
        $this->ir((int) $aula['nucleo_id'], substr($aula['data'], 0, 7));
    }

    // ── Internos ────────────────────────────────────────────────────────────

    private function nucleos(): array
    {
        Auth::requireAdminArea();
        Permissao::requer('historico.lancar');
        [$w, $p] = Escopo::whereIn(Escopo::nucleosPermitidos((int) Auth::id()), 'n.id');
        $stmt = Database::getInstance()->prepare("SELECT n.id, n.nome, pr.nome AS projeto FROM nucleos n JOIN projetos pr ON pr.id = n.projeto_id WHERE $w ORDER BY pr.nome, n.nome");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Inclui quem já deu aula no núcleo e hoje está desligado. */
    private function professores(int $nucleoId): array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT u.id, u.nome FROM usuarios u WHERE u.perfil = 'professor' AND (
                u.id IN (SELECT usuario_id FROM nucleo_professores WHERE nucleo_id = ?)
                OR u.id IN (SELECT professor_id FROM aulas_previstas WHERE nucleo_id = ?)) ORDER BY u.nome
        ");
        $stmt->execute([$nucleoId, $nucleoId]);
        return $stmt->fetchAll();
    }

    private function relatorioFechado(PDO $db, int $nucleoId, string $data): bool
    {
        $stmt = $db->prepare("SELECT 1 FROM relatorios WHERE nucleo_id = ? AND status IN ('enviado','aprovado') AND ? BETWEEN periodo_inicio AND periodo_fim LIMIT 1");
        $stmt->execute([$nucleoId, $data]);
        return (bool) $stmt->fetch();
    }

    private function voltar(int $nucleoId, string $mes, array $errors): never
    {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data']   = $_POST;
        $_SESSION['flash_error'] = $errors['_geral'] ?? 'Revise: ' . reset($errors);
        $this->ir($nucleoId, $mes ?: date('Y-m'));
    }

    private function ir(int $nucleoId, string $mes): never
    {
        header('Location: ' . APP_URL . "/admin/historico?nucleo=$nucleoId&mes=$mes");
        exit;
    }
}
