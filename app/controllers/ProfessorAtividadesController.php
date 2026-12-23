<?php

/**
 * Atividades diárias — o professor registra o que aconteceu na aula
 * (Etapa 12). O checklist do projeto (Etapa 13, configurado pelo admin em
 * /admin/projetos/{id}/requisitos) aparece como guia informativo — nunca
 * bloqueia o registro, já que as exigências reais ainda não foram definidas
 * pelos responsáveis de cada projeto.
 */
class ProfessorAtividadesController
{
    private const PER_PAGE = 20;

    private function assertNucleo(): int
    {
        return (int) Operacional::exigirNucleo()['id'];
    }

    /** Professor vê os próprios registros; o monitor, todos do núcleo. */
    private function filtroAutor(string $alias): array
    {
        return Operacional::ehMonitor() ? ['1=1', []] : ["$alias.professor_id = ?", [Auth::id()]];
    }

    /** Chamadas recentes às quais a atividade pode ser ligada. */
    private function chamadasRecentes(PDO $db, int $nucleoId): array
    {
        [$autor, $autorParams] = $this->filtroAutor('c');
        $stmt = $db->prepare("
            SELECT c.id, c.data_aula, c.professor_id, c.registrado_retroativamente, u.nome AS professor_nome,
                   ap.id AS aula_id, ap.horario_inicio,
                   (SELECT COUNT(*) FROM atividades a WHERE a.chamada_id = c.id) AS total_atividades
            FROM chamadas c
            JOIN usuarios u ON u.id = c.professor_id
            LEFT JOIN aulas_previstas ap ON ap.chamada_id = c.id
            WHERE c.nucleo_id = ? AND $autor
            ORDER BY c.data_aula DESC, c.id DESC LIMIT 30
        ");
        $stmt->execute(array_merge([$nucleoId], $autorParams));
        return $stmt->fetchAll();
    }

    public function index(): void
    {
        Operacional::requer();
        $nucleoId = $this->assertNucleo();
        $db       = Database::getInstance();

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $off  = ($page - 1) * self::PER_PAGE;

        [$autor, $autorParams] = $this->filtroAutor('a');
        $params = array_merge([$nucleoId], $autorParams);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM atividades a WHERE a.nucleo_id = ? AND $autor");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT a.*, u.nome AS professor_nome, COUNT(ae.id) AS total_evidencias
            FROM atividades a
            JOIN usuarios u ON u.id = a.professor_id
            LEFT JOIN atividade_evidencias ae ON ae.atividade_id = a.id
            WHERE a.nucleo_id = ? AND $autor
            GROUP BY a.id, u.nome
            ORDER BY a.data DESC, a.criado_em DESC
            LIMIT " . self::PER_PAGE . " OFFSET $off
        ");
        $stmt->execute($params);
        $atividades = $stmt->fetchAll();

        $totalPages = (int) ceil($total / self::PER_PAGE);
        $data = compact('atividades', 'page', 'total', 'totalPages');
        require_once ROOT_PATH . '/app/views/professor/atividades/index.php';
    }

    public function formNovo(): void
    {
        Operacional::requer();
        $nucleoId = $this->assertNucleo();
        $db       = Database::getInstance();

        $stmt = $db->prepare("
            SELECT pr.* FROM projeto_requisitos pr
            JOIN nucleos n ON n.projeto_id = pr.projeto_id
            WHERE n.id = ? AND pr.status = 'ativo'
            ORDER BY pr.ordem ASC
        ");
        $stmt->execute([$nucleoId]);
        $requisitos = $stmt->fetchAll();

        // Já abre na chamada recém-lançada ou, sem indicação, na última de hoje sem atividade.
        $chamadas  = $this->chamadasRecentes($db, $nucleoId);
        $chamadaId = (int) ($_GET['chamada'] ?? 0);
        if (!$chamadaId) {
            foreach ($chamadas as $c) {
                if ($c['data_aula'] === date('Y-m-d') && !$c['total_atividades']) { $chamadaId = (int) $c['id']; break; }
            }
        }

        $nucleo      = Operacional::nucleo();
        $monitor     = Operacional::ehMonitor();
        $professores = $monitor ? Operacional::professoresDoNucleo($nucleoId) : [];
        $dataHoje    = date('Y-m-d');
        $stmt = $db->prepare("SELECT nome, autoriza_imagem FROM alunos WHERE nucleo_id = ? AND status = 'ativo' AND (autoriza_imagem = 0 OR autoriza_imagem IS NULL) ORDER BY nome");
        $stmt->execute([$nucleoId]);
        $semImagem = $stmt->fetchAll();
        $data = compact('semImagem', 'requisitos', 'dataHoje', 'chamadas', 'chamadaId', 'nucleo', 'monitor', 'professores');
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $data['limites'] = Upload::limites();
        require_once ROOT_PATH . '/app/views/professor/atividades/nova.php';
    }

    public function store(): void
    {
        Operacional::requer();
        Security::verifyCsrf();
        require_once ROOT_PATH . '/app/helpers/Cronograma.php';
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $nucleo   = Operacional::exigirNucleo();
        $nucleoId = (int) $nucleo['id'];
        $db       = Database::getInstance();

        $horario     = Security::sanitize($_POST['horario'] ?? '');
        $descricao   = Security::sanitize($_POST['descricao'] ?? '');
        $observacoes = Security::sanitize($_POST['observacoes'] ?? '');
        $errors      = [];

        // Ligada a uma chamada: data e professor vêm dela.
        $chamadaId = (int) ($_POST['chamada_id'] ?? 0);
        $chamada   = $chamadaId ? (array_column($this->chamadasRecentes($db, $nucleoId), null, 'id')[$chamadaId] ?? null) : null;
        if ($chamadaId && !$chamada) $errors['chamada_id'] = 'Chamada não encontrada nesse núcleo.';

        $dataAtiv    = $chamada['data_aula'] ?? Security::sanitize($_POST['data'] ?? '');
        $professorId = $chamada ? (int) $chamada['professor_id'] : Operacional::professorResponsavel($nucleoId);

        if (!$chamadaId) {
            $d = DateTime::createFromFormat('!Y-m-d', $dataAtiv);
            if (!$d || $d->format('Y-m-d') !== $dataAtiv) $errors['data'] = 'Data inválida.';
            elseif ($dataAtiv > date('Y-m-d')) $errors['data'] = 'Não é possível registrar atividade futura.';
            if (!$professorId) $errors['professor_id'] = 'Selecione o professor da aula.';
        }
        if (mb_strlen($descricao) < 5) $errors['descricao'] = 'Descreva o que aconteceu (mínimo 5 caracteres).';
        if ($horario !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horario)) $errors['horario'] = 'Horário inválido.';

        $fotos = [];
        if (!$errors) {
            try {
                $fotos = Upload::evidencias($_FILES['evidencias'] ?? null);
            } catch (RuntimeException $e) {
                $errors['evidencias'] = $e->getMessage();
            }
        }
        if ($errors) $this->voltarAoFormulario($errors);

        // Fora do prazo do projeto o registro é aceito, mas fica marcado.
        $retroativo = $dataAtiv < Cronograma::dataLimite((int) $nucleo['prazo_chamada_dias'])
            || !empty($chamada['registrado_retroativamente']);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "INSERT INTO atividades (nucleo_id, professor_id, registrado_por, aula_prevista_id, chamada_id, data, horario, descricao, observacoes, status, registrado_retroativamente, criado_em)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'concluida', ?, NOW())"
            );
            $stmt->execute([
                $nucleoId, $professorId, Operacional::ehMonitor() ? Auth::id() : null,
                $chamada['aula_id'] ?? null, $chamada['id'] ?? null,
                $dataAtiv, $horario !== '' ? $horario . ':00' : ($chamada['horario_inicio'] ?? null),
                $descricao, $observacoes ?: null, $retroativo ? 1 : 0,
            ]);
            $atividadeId = (int) $db->lastInsertId();

            $evStmt = $db->prepare("INSERT INTO atividade_evidencias (atividade_id, tipo, arquivo_path, arquivo_original, enviado_por, criado_em) VALUES (?, 'foto', ?, ?, ?, NOW())");
            foreach ($fotos as $f) {
                $evStmt->execute([$atividadeId, $f['path'], $f['original'], Auth::id()]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            Upload::apagarEvidencias($fotos);
            error_log('[ProfessorAtividades] ' . $e->getMessage());
            $this->voltarAoFormulario(['_geral' => 'Erro ao salvar atividade. Tente novamente.']);
        }

        Security::auditLog('cadastro', 'atividades', $atividadeId);
        $n = count($fotos);
        $_SESSION['flash_success'] = 'Atividade registrada' . ($n ? " com $n foto" . ($n > 1 ? 's' : '') : '') . '.';
        header('Location: ' . APP_URL . '/professor/atividades/' . $atividadeId);
        exit;
    }

    /** Volta preservando o texto digitado (as fotos o navegador não permite repor). */
    private function voltarAoFormulario(array $errors): never
    {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data']   = $_POST;
        $_SESSION['flash_error'] = $errors['_geral'] ?? $errors['evidencias'] ?? 'Revise os campos destacados.';
        header('Location: ' . APP_URL . '/professor/atividades/nova');
        exit;
    }

    public function show(string $id): void
    {
        Operacional::requer();
        $nucleoId = $this->assertNucleo();
        $id       = (int) $id;
        $db       = Database::getInstance();

        [$autor, $autorParams] = $this->filtroAutor('a');
        $stmt = $db->prepare("
            SELECT a.*, u.nome AS professor_nome, r.nome AS registrado_por_nome
            FROM atividades a
            JOIN usuarios u ON u.id = a.professor_id
            LEFT JOIN usuarios r ON r.id = a.registrado_por
            WHERE a.id = ? AND a.nucleo_id = ? AND $autor LIMIT 1
        ");
        $stmt->execute(array_merge([$id, $nucleoId], $autorParams));
        $atividade = $stmt->fetch();

        if (!$atividade) {
            $_SESSION['flash_error'] = 'Atividade não encontrada.';
            header('Location: ' . APP_URL . '/professor/atividades');
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM atividade_evidencias WHERE atividade_id = ? ORDER BY criado_em DESC");
        $stmt->execute([$id]);
        $evidencias = $stmt->fetchAll();

        $data = compact('atividade', 'evidencias');
        require_once ROOT_PATH . '/app/views/professor/atividades/show.php';
    }
}
