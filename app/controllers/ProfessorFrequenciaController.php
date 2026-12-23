<?php

class ProfessorFrequenciaController
{
    private function assertNucleo(): int
    {
        return (int) Operacional::exigirNucleo()['id'];
    }

    /** Professor vê as próprias chamadas; o monitor, todas do núcleo. */
    private function filtroAutor(): array
    {
        return Operacional::ehMonitor() ? ['1=1', []] : ['c.professor_id = ?', [Auth::id()]];
    }

    // ── Histórico de chamadas ────────────────────────────────────────────────

    public function index(): void
    {
        Operacional::requer();
        $nucleoId = $this->assertNucleo();
        $db       = Database::getInstance();

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $off  = ($page - 1) * 20;

        [$autor, $autorParams] = $this->filtroAutor();
        $params = array_merge([$nucleoId], $autorParams);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM chamadas c WHERE c.nucleo_id = ? AND $autor");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT c.*, u.nome AS professor_nome,
                   COUNT(cp.id)           AS total_alunos,
                   SUM(cp.presente)       AS total_presentes,
                   ROUND(AVG(cp.presente)*100) AS pct_presenca
            FROM chamadas c
            JOIN usuarios u ON u.id = c.professor_id
            LEFT JOIN chamada_presencas cp ON cp.chamada_id = c.id
            WHERE c.nucleo_id = ? AND $autor
            GROUP BY c.id, u.nome
            ORDER BY c.data_aula DESC, c.id DESC
            LIMIT 20 OFFSET $off
        ");
        $stmt->execute($params);
        $chamadas = $stmt->fetchAll();

        $totalPages = (int) ceil($total / 20);

        $data = compact('chamadas', 'page', 'total', 'totalPages');
        require_once ROOT_PATH . '/app/views/professor/frequencia/index.php';
    }

    // ── Nova chamada ──────────────────────────────────────────────────────────

    public function formNova(): void
    {
        Operacional::requer();
        require_once ROOT_PATH . '/app/helpers/Cronograma.php';
        $db      = Database::getInstance();
        $nucleo  = Operacional::exigirNucleo();
        $monitor = Operacional::ehMonitor();

        // Lançamento retroativo liberado por justificativa de falta de internet (Etapa 15-16)
        $retroativa = null;
        $retroativaId = (int) ($_GET['retroativa'] ?? 0);
        if ($retroativaId) {
            $retroativa = $this->buscarRetroativaLiberada($db, $retroativaId);
            if (!$retroativa) {
                $_SESSION['flash_error'] = 'Lançamento retroativo não disponível para essa aula.';
                header('Location: ' . APP_URL . '/professor/justificativas');
                exit;
            }
        }
        $nucleoId = (int) ($retroativa['nucleo_id'] ?? $nucleo['id']);

        // Alunos ativos do núcleo
        $stmt = $db->prepare(
            "SELECT id, nome, foto FROM alunos
             WHERE nucleo_id = ? AND status = 'ativo'
             ORDER BY nome ASC"
        );
        $stmt->execute([$nucleoId]);
        $alunos = $stmt->fetchAll();

        if (empty($alunos)) {
            $_SESSION['flash_error'] = 'Nenhum aluno ativo no núcleo para registrar chamada.';
            header('Location: ' . APP_URL . '/professor/frequencia');
            exit;
        }

        if ($monitor) {
            Cronograma::gerarOcorrenciasParaData($db, date('Y-m-d'));
        }
        $aulas       = $retroativa ? [] : Cronograma::aulasParaLancar($db, $nucleoId, $monitor ? null : (int) Auth::id());
        $professores = $monitor ? Operacional::professoresDoNucleo($nucleoId) : [];
        $dataMinima  = Cronograma::dataLimite((int) $nucleo['prazo_chamada_dias']);
        $antigo      = $_SESSION['form_data'] ?? [];
        unset($_SESSION['form_data']);

        $data = compact('alunos', 'nucleo', 'monitor', 'aulas', 'professores', 'dataMinima', 'retroativa', 'antigo');
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $data['limites'] = Upload::limites();
        require_once ROOT_PATH . '/app/views/professor/frequencia/nova.php';
    }

    /** Aula com justificativa "sem_internet" enviada, pertencente ao professor logado, ainda sem chamada lançada. */
    private function buscarRetroativaLiberada(PDO $db, int $aulaPrevistaId): array|false
    {
        $stmt = $db->prepare("
            SELECT ap.*, ja.id AS justificativa_id, n.nome AS nucleo_nome
            FROM aulas_previstas ap
            JOIN nucleos n ON n.id = ap.nucleo_id
            JOIN justificativas_ausencia ja ON ja.aula_prevista_id = ap.id
            WHERE ap.id = ? AND ap.professor_id = ? AND ja.tipo = 'sem_internet' AND ap.chamada_id IS NULL
            LIMIT 1
        ");
        $stmt->execute([$aulaPrevistaId, Auth::id()]);
        return $stmt->fetch();
    }

    public function store(): void
    {
        Operacional::requer();
        Security::verifyCsrf();
        require_once ROOT_PATH . '/app/helpers/Cronograma.php';
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $db      = Database::getInstance();
        $nucleo  = Operacional::exigirNucleo();
        $monitor = Operacional::ehMonitor();

        // Data e professor vêm da aula prevista, nunca do formulário. Só a aula
        // fora do cronograma tem data informada, e ela respeita o prazo.
        $retroativaId = (int) ($_POST['retroativa_id'] ?? 0);
        $aulaId       = (int) ($_POST['aula_prevista_id'] ?? 0);
        $aula         = null;

        if ($retroativaId) {
            $aula = $this->buscarRetroativaLiberada($db, $retroativaId);
            if (!$aula) $this->voltar('Lançamento retroativo não disponível para essa aula.', '/professor/justificativas');
        } else {
            $abertas = Cronograma::aulasParaLancar($db, (int) $nucleo['id'], $monitor ? null : (int) Auth::id());
            if ($aulaId) {
                $aula = array_column($abertas, null, 'id')[$aulaId] ?? null;
                if (!$aula) $this->voltar('Essa aula já tem chamada ou o prazo para lançar terminou.');
            }
        }

        $nucleoId    = (int) ($aula['nucleo_id'] ?? $nucleo['id']);
        $professorId = $aula ? (int) $aula['professor_id'] : Operacional::professorResponsavel($nucleoId);
        $dataAula    = $aula['data'] ?? Security::sanitize($_POST['data_aula'] ?? '');

        if (!$professorId) $this->voltar('Selecione o professor responsável pela aula.');
        if (!$aula) {
            $d = DateTime::createFromFormat('!Y-m-d', $dataAula);
            if (!$d || $d->format('Y-m-d') !== $dataAula) $this->voltar('Data inválida.');
            if ($dataAula > date('Y-m-d')) $this->voltar('Não é possível registrar chamada para uma data futura.');
            $minima = Cronograma::dataLimite((int) $nucleo['prazo_chamada_dias']);
            if ($dataAula < $minima) {
                $this->voltar('O prazo para lançar essa data terminou. É possível lançar aulas a partir de ' . date('d/m/Y', strtotime($minima)) . '.');
            }
            foreach ($abertas as $a) {
                if ($a['data'] === $dataAula && (int) $a['professor_id'] === $professorId) {
                    $this->voltar('Há aula no cronograma nessa data (' . substr($a['horario_inicio'], 0, 5) . '). Selecione-a na lista de aulas.');
                }
            }
        }

        $allStmt = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ? AND status = 'ativo'");
        $allStmt->execute([$nucleoId]);
        $todosIds = $allStmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($todosIds)) $this->voltar('Nenhum aluno ativo encontrado.');

        $presentesSet = array_flip(array_filter((array) ($_POST['presentes'] ?? []), fn($v) => is_numeric($v)));

        // Fotos no lançamento retroativo (Etapa 16). No fluxo normal elas vão na atividade.
        $fotos = [];
        if ($retroativaId) {
            try {
                $fotos = Upload::evidencias($_FILES['evidencias'] ?? null);
            } catch (RuntimeException $e) {
                $this->voltar($e->getMessage(), '/professor/frequencia/nova?retroativa=' . $retroativaId);
            }
        }

        $db->beginTransaction();
        try {
            // Trava o núcleo: dois toques em "Salvar", ou professor e monitor ao
            // mesmo tempo, não podem gerar duas chamadas da mesma aula.
            $db->prepare("SELECT id FROM nucleos WHERE id = ? FOR UPDATE")->execute([$nucleoId]);
            if ($aula) {
                $livre = $db->prepare("SELECT chamada_id IS NULL FROM aulas_previstas WHERE id = ? FOR UPDATE");
                $livre->execute([$aula['id']]);
                $duplicada = !$livre->fetchColumn();
            } else {
                $existe = $db->prepare("SELECT 1 FROM chamadas WHERE nucleo_id = ? AND professor_id = ? AND data_aula = ? LIMIT 1 FOR UPDATE");
                $existe->execute([$nucleoId, $professorId, $dataAula]);
                $duplicada = (bool) $existe->fetch();
            }
            if ($duplicada) {
                $db->rollBack();
                Upload::apagarEvidencias($fotos);
                $this->voltar('A chamada dessa aula já foi registrada.', '/professor/frequencia');
            }

            $registradoPor = $monitor ? Auth::id() : null;
            $db->prepare(
                "INSERT INTO chamadas (nucleo_id, professor_id, registrado_por, data_aula, registrado_retroativamente, justificativa_ausencia_id, criado_em)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())"
            )->execute([
                $nucleoId, $professorId, $registradoPor, $dataAula,
                $retroativaId ? 1 : 0, $aula['justificativa_id'] ?? null,
            ]);
            $chamadaId = (int) $db->lastInsertId();

            $presStmt = $db->prepare("INSERT INTO chamada_presencas (chamada_id, aluno_id, presente) VALUES (?, ?, ?)");
            foreach ($todosIds as $alunoId) {
                $presStmt->execute([$chamadaId, $alunoId, isset($presentesSet[$alunoId]) ? 1 : 0]);
            }

            if ($aula) {
                // A retroativa continua "justificada": a chamada só complementa o registro.
                $db->prepare("UPDATE aulas_previstas SET chamada_id = ?, status = IF(status = 'justificada', status, 'realizada') WHERE id = ?")
                   ->execute([$chamadaId, $aula['id']]);
            }

            if ($fotos) {
                $db->prepare(
                    "INSERT INTO atividades (nucleo_id, professor_id, aula_prevista_id, chamada_id, data, descricao, registrado_retroativamente, criado_em)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())"
                )->execute([
                    $nucleoId, $professorId, $aula['id'], $chamadaId, $dataAula,
                    'Lançamento retroativo — aula sem registro no dia por falta de internet no local.',
                ]);
                $atividadeId = (int) $db->lastInsertId();
                $evStmt = $db->prepare(
                    "INSERT INTO atividade_evidencias (atividade_id, tipo, arquivo_path, arquivo_original, enviado_por, criado_em) VALUES (?, 'foto', ?, ?, ?, NOW())"
                );
                foreach ($fotos as $f) {
                    $evStmt->execute([$atividadeId, $f['path'], $f['original'], Auth::id()]);
                }
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            Upload::apagarEvidencias($fotos);
            error_log('[Frequencia] ' . $e->getMessage());
            $this->voltar('Erro ao salvar chamada. Tente novamente.');
        }

        unset($_SESSION['form_data']);
        $totalPresentes = count(array_filter($todosIds, fn($id) => isset($presentesSet[$id])));
        Security::auditLog('cadastro', 'chamadas', $chamadaId);

        $_SESSION['flash_success'] = sprintf(
            '%sChamada registrada para %s — %d/%d presente%s.%s',
            $retroativaId ? 'Lançamento retroativo concluído. ' : '',
            date('d/m/Y', strtotime($dataAula)),
            $totalPresentes,
            count($todosIds),
            $totalPresentes !== 1 ? 's' : '',
            $retroativaId ? '' : ' Agora registre a atividade e as fotos.'
        );
        header('Location: ' . APP_URL . ($retroativaId ? '/professor/frequencia' : '/professor/atividades/nova?chamada=' . $chamadaId));
        exit;
    }

    /** Volta com aviso, preservando o que já foi marcado na lista. */
    private function voltar(string $msg, string $rota = '/professor/frequencia/nova'): never
    {
        $_SESSION['flash_error'] = $msg;
        if ($rota === '/professor/frequencia/nova') {
            $_SESSION['form_data'] = $_POST;
        }
        header('Location: ' . APP_URL . $rota);
        exit;
    }

    // ── Detalhe de chamada ───────────────────────────────────────────────────

    public function show(string $id): void
    {
        Operacional::requer();
        $nucleoId = $this->assertNucleo();
        $db       = Database::getInstance();

        [$autor, $autorParams] = $this->filtroAutor();
        $stmt = $db->prepare("
            SELECT c.*, u.nome AS professor_nome, r.nome AS registrado_por_nome
            FROM chamadas c
            JOIN usuarios u ON u.id = c.professor_id
            LEFT JOIN usuarios r ON r.id = c.registrado_por
            WHERE c.id = ? AND c.nucleo_id = ? AND $autor LIMIT 1
        ");
        $stmt->execute(array_merge([(int) $id, $nucleoId], $autorParams));
        $chamada = $stmt->fetch();

        if (!$chamada) {
            $_SESSION['flash_error'] = 'Chamada não encontrada.';
            header('Location: ' . APP_URL . '/professor/frequencia');
            exit;
        }

        $stmt = $db->prepare("
            SELECT a.id, a.nome, a.foto, cp.presente
            FROM chamada_presencas cp
            JOIN alunos a ON a.id = cp.aluno_id
            WHERE cp.chamada_id = ?
            ORDER BY a.nome ASC
        ");
        $stmt->execute([(int) $id]);
        $presencas = $stmt->fetchAll();

        $data = compact('chamada', 'presencas');
        require_once ROOT_PATH . '/app/views/professor/frequencia/show.php';
    }
}
