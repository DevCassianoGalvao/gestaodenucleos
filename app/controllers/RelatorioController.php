<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
require_once ROOT_PATH . '/app/helpers/Relatorio.php';

/** Relatórios periódicos: preenchimento, envio, aprovação, PDF e painel de acompanhamento. */
class RelatorioController
{
    private const PERMISSOES = ['relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar'];

    public function index(): void
    {
        Auth::requireAuth();
        if (Operacional::pode()) $this->doNucleo();
        else $this->painel();
    }

    /** Professor e monitor: os relatórios do próprio núcleo. */
    private function doNucleo(): void
    {
        $nucleo = Operacional::exigirNucleo();
        $db     = Database::getInstance();
        $stmt   = $db->prepare("SELECT projeto_id FROM nucleos WHERE id = ?");
        $stmt->execute([$nucleo['id']]);
        $projetoId = (int) $stmt->fetchColumn();

        $linhas = [];
        foreach (Relatorio::modelos([$projetoId], 'nucleo') as $m) {
            $rels = $this->existentes([(int) $m['id']]);
            foreach (Relatorio::periodos($m) as $p) {
                $rel = $rels["{$m['id']}-{$nucleo['id']}-{$p['inicio']}"] ?? null;
                $linhas[] = ['modelo' => $m, 'periodo' => $p, 'rel' => $rel, 'situacao' => Relatorio::situacao($rel, $p)];
            }
        }
        usort($linhas, fn($a, $b) => $b['periodo']['inicio'] <=> $a['periodo']['inicio']);
        require_once ROOT_PATH . '/app/views/relatorios/index.php';
    }

    /** Equipe administrativa: quem está em dia, atrasado e pendente. */
    private function painel(): void
    {
        Auth::requireAdminArea();
        Permissao::requer(self::PERMISSOES);
        $db  = Database::getInstance();
        $uid = (int) Auth::id();

        $modelos = Relatorio::modelos(Escopo::projetosPermitidos($uid));
        $inteiros = Escopo::projetosInteiros($uid);
        $modelos = array_values(array_filter($modelos, fn($m) => $m['tipo'] === 'nucleo' || in_array((int) $m['projeto_id'], $inteiros, true)));

        $porId  = array_column($modelos, null, 'id');
        $modelo = $porId[(int) ($_GET['modelo'] ?? 0)] ?? ($modelos[0] ?? null);

        $periodos = $modelo ? Relatorio::periodos($modelo) : [];
        // Abre no último período encerrado, que é o que está sendo cobrado.
        $periodo = null;
        foreach ($periodos as $p) {
            if ($p['inicio'] === ($_GET['periodo'] ?? '')) $periodo = $p;
        }
        foreach ($periodos as $p) {
            if (!$periodo && $p['fim'] < date('Y-m-d')) $periodo = $p;
        }
        $periodo ??= $periodos[0] ?? null;

        $linhas = [];
        $resumo = ['em_dia' => 0, 'analise' => 0, 'pendente' => 0, 'atrasado' => 0, 'andamento' => 0];
        if ($modelo && $periodo) {
            $rels = $this->existentes([(int) $modelo['id']]);
            if ($modelo['tipo'] === 'nucleo') {
                $ids = array_intersect(
                    Relatorio::nucleosDoProjeto((int) $modelo['projeto_id'], $periodo['inicio'], $periodo['fim']),
                    Escopo::nucleosPermitidos($uid)
                );
                $dados = RelatorioDados::calcular($db, array_values($ids), $periodo['inicio'], $periodo['fim'], false);
                foreach ($dados['nucleos'] as $n) {
                    $rel = $rels["{$modelo['id']}-{$n['id']}-{$periodo['inicio']}"] ?? null;
                    $linhas[] = ['nucleo' => $n, 'rel' => $rel, 'situacao' => Relatorio::situacao($rel, $periodo)];
                }
            } else {
                $rel = $rels["{$modelo['id']}-0-{$periodo['inicio']}"] ?? null;
                $linhas[] = ['nucleo' => null, 'rel' => $rel, 'situacao' => Relatorio::situacao($rel, $periodo)];
            }
            foreach ($linhas as $l) $resumo[$l['situacao'][2]]++;
        }

        // Fila de aprovação, de qualquer período.
        $fila = [];
        if (Permissao::has($uid, 'relatorios.aprovar') && $modelos) {
            [$w, $p] = Escopo::whereIn(array_map('intval', array_column($modelos, 'id')), 'r.modelo_id');
            $stmt = $db->prepare("
                SELECT r.*, m.nome AS modelo_nome, n.nome AS nucleo_nome, u.nome AS enviado_nome FROM relatorios r
                JOIN relatorio_modelos m ON m.id = r.modelo_id LEFT JOIN nucleos n ON n.id = r.nucleo_id LEFT JOIN usuarios u ON u.id = r.enviado_por
                WHERE $w AND r.status = 'enviado' ORDER BY r.enviado_em
            ");
            $stmt->execute($p);
            $fila = array_filter($stmt->fetchAll(), fn($r) => Relatorio::podeAvaliar($r));
        }
        require_once ROOT_PATH . '/app/views/relatorios/painel.php';
    }

    /** Cria o rascunho do período, ou abre o que já existe. */
    public function abrir(): void
    {
        Auth::requireAuth();
        Security::verifyCsrf();
        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM relatorio_modelos WHERE id = ? AND status = 'ativo'");
        $stmt->execute([(int) ($_POST['modelo_id'] ?? 0)]);
        $m = $stmt->fetch();
        if (!$m) $this->sair('Modelo de relatório não encontrado.');

        $nucleoId = $m['tipo'] === 'nucleo' ? (int) ($_POST['nucleo_id'] ?? 0) : null;
        if ($m['tipo'] === 'nucleo') {
            $stmt = $db->prepare("SELECT 1 FROM nucleos WHERE id = ? AND projeto_id = ?");
            $stmt->execute([$nucleoId, $m['projeto_id']]);
            if (!$stmt->fetch()) $this->sair('Núcleo não encontrado nesse projeto.');
        }
        if (!Relatorio::podePreencher((int) $m['projeto_id'], $nucleoId)) Auth::negar();

        $periodo = null;
        foreach (Relatorio::periodos($m) as $p) if ($p['inicio'] === ($_POST['periodo'] ?? '')) $periodo = $p;
        if (!$periodo) $this->sair('Período inválido.');

        $chave = "{$m['id']}-" . (int) $nucleoId . "-{$periodo['inicio']}";
        $db->prepare("
            INSERT IGNORE INTO relatorios (modelo_id, projeto_id, nucleo_id, periodo_inicio, periodo_fim, chave, criado_por)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([$m['id'], $m['projeto_id'], $nucleoId, $periodo['inicio'], $periodo['fim'], $chave, Auth::id()]);
        $stmt = $db->prepare("SELECT id FROM relatorios WHERE chave = ?");
        $stmt->execute([$chave]);
        $this->ir((int) $stmt->fetchColumn());
    }

    public function show(string $id): void
    {
        $r = $this->carregar($id);
        $preenche   = $r['editavel'] && Relatorio::podePreencher((int) $r['projeto_id'], $r['nucleo_id'] ? (int) $r['nucleo_id'] : null);
        $avalia     = Relatorio::podeAvaliar($r);
        $pendencias = $r['editavel'] ? Relatorio::pendencias($r) : [];
        $disponiveis = $preenche ? Relatorio::fotosDisponiveis($r) : [];
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $limites = Upload::limites();
        require_once ROOT_PATH . '/app/views/relatorios/show.php';
    }

    public function salvar(string $id): void
    {
        $r = $this->carregar($id);
        Security::verifyCsrf();
        if (!$r['editavel'] || !Relatorio::podePreencher((int) $r['projeto_id'], $r['nucleo_id'] ? (int) $r['nucleo_id'] : null)) Auth::negar();
        require_once ROOT_PATH . '/app/helpers/Upload.php';
        $db = Database::getInstance();

        // Textos
        $conteudo = $r['conteudo'];
        foreach ($r['secoes'] as $s) {
            $e = $_POST['s'][$s['id']] ?? null;
            if (!is_array($e)) continue;
            $c = [];
            if (isset($e['texto'])) $c['texto'] = mb_substr(Security::sanitize((string) $e['texto']), 0, 20000);
            if (isset($e['data']))  $c['data']  = Metas::data((string) $e['data']) ?? '';
            foreach ((array) ($e['metas'] ?? []) as $metaId => $m) {
                $c['metas'][(int) $metaId] = [
                    'alcancado'     => mb_substr(Security::sanitize((string) ($m['alcancado'] ?? '')), 0, 200),
                    'justificativa' => mb_substr(Security::sanitize((string) ($m['justificativa'] ?? '')), 0, 3000),
                ];
            }
            $conteudo[$s['id']] = $c;
        }

        // Fotos novas (reunião). Uma falha não pode perder o texto digitado.
        $erroFoto = null;
        $novas = [];
        foreach ($r['secoes'] as $s) {
            if ($s['tipo'] !== 'reuniao') continue;
            try {
                $novas[$s['id']] = Upload::evidencias($_FILES['f_' . $s['id']] ?? null, 'relatorios');
            } catch (RuntimeException $e) {
                $erroFoto = str_replace('Nada foi gravado', 'O texto foi salvo, as fotos não', $e->getMessage());
            }
        }

        $apagar = [];
        $db->beginTransaction();
        try {
            // Só grava se ainda estiver editável (outra pessoa pode ter enviado agora).
            $trava = $db->prepare("SELECT status FROM relatorios WHERE id = ? FOR UPDATE");
            $trava->execute([$r['id']]);
            if (!in_array($trava->fetchColumn(), ['rascunho', 'devolvido'], true)) throw new RuntimeException('já enviado');

            $db->prepare("UPDATE relatorios SET conteudo = ? WHERE id = ?")->execute([json_encode($conteudo, JSON_UNESCAPED_UNICODE), $r['id']]);

            $ins = $db->prepare("INSERT INTO relatorio_fotos (relatorio_id, secao, evidencia_id, arquivo_path, arquivo_original, legenda) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($r['secoes'] as $s) {
                if ($s['tipo'] === 'fotos' && isset($_POST['fotos_enviadas'][$s['id']])) {
                    $opcoes = array_column(Relatorio::fotosDisponiveis($r), null, 'id');
                    $db->prepare("DELETE FROM relatorio_fotos WHERE relatorio_id = ? AND secao = ?")->execute([$r['id'], $s['id']]);
                    foreach (array_unique((array) ($_POST['escolhidas'][$s['id']] ?? [])) as $ev) {
                        if (!$f = $opcoes[(int) $ev] ?? null) continue;
                        $leg = date('d/m/Y', strtotime($f['data'])) . ': ' . mb_strimwidth($f['descricao'], 0, 150, '...');
                        if (!$r['nucleo_id']) $leg = $f['nucleo'] . ', ' . $leg;
                        $ins->execute([$r['id'], $s['id'], $f['id'], $f['arquivo_path'], $f['arquivo_original'], $leg]);
                    }
                }
                foreach ($novas[$s['id']] ?? [] as $f) {
                    $ins->execute([$r['id'], $s['id'], null, $f['path'], $f['original'], $s['titulo']]);
                }
            }
            foreach ((array) ($_POST['remover'] ?? []) as $fid) {
                $q = $db->prepare("SELECT * FROM relatorio_fotos WHERE id = ? AND relatorio_id = ? AND evidencia_id IS NULL");
                $q->execute([(int) $fid, $r['id']]);
                if ($f = $q->fetch()) {
                    $apagar[] = ['path' => $f['arquivo_path'], 'original' => $f['arquivo_original']];
                    $db->prepare("DELETE FROM relatorio_fotos WHERE id = ?")->execute([$f['id']]);
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            foreach ($novas as $l) Upload::apagarEvidencias($l);
            error_log('[Relatorio] ' . $e->getMessage());
            $_SESSION['flash_error'] = $e->getMessage() === 'já enviado' ? 'Este relatório já foi enviado por outra pessoa.' : 'Erro ao salvar. Tente novamente.';
            $this->ir((int) $r['id']);
        }
        Upload::apagarEvidencias($apagar);

        if ($erroFoto) {
            $_SESSION['flash_error'] = $erroFoto;
            $this->ir((int) $r['id']);
        }
        if (($_POST['acao'] ?? '') === 'enviar') $this->enviar((int) $r['id']);
        $_SESSION['flash_success'] = 'Rascunho salvo.';
        $this->ir((int) $r['id']);
    }

    private function enviar(int $id): never
    {
        $r     = Relatorio::buscar($id);
        $falta = Relatorio::pendencias($r);
        if ($falta) {
            $_SESSION['flash_error'] = 'Rascunho salvo, mas ainda não dá para enviar. Veja o que falta.';
            $this->ir($id);
        }

        $congelado = json_encode(array_intersect_key($r, array_flip([
            'secoes', 'termo', 'dados', 'metas', 'entregues', 'min_fotos_aula',
            'modelo_nome', 'projeto_nome', 'projeto_logo', 'instituto_nome', 'nucleo_nome', 'municipio', 'estado',
        ])), JSON_UNESCAPED_UNICODE);
        $hashFotos = [];
        foreach ($r['fotos'] as $lista) foreach ($lista as $f) $hashFotos[] = @hash_file('sha256', UPLOAD_PATH . '/' . ($f['arquivo_original'] ?: $f['arquivo_path']));
        $codigo = hash('sha256', $congelado . json_encode($r['conteudo']) . implode('', $hashFotos));

        $stmt = Database::getInstance()->prepare("
            UPDATE relatorios SET status = 'enviado', congelado = ?, codigo = ?, enviado_por = ?, enviado_em = NOW()
            WHERE id = ? AND status IN ('rascunho','devolvido')
        ");
        $stmt->execute([$congelado, $codigo, Auth::id(), $id]);
        if ($stmt->rowCount()) {
            Relatorio::registrarEvento($id, 'enviado');
            Security::auditLog('envio', 'relatorios', $id);
        }
        $_SESSION['flash_success'] = 'Relatório enviado para aprovação.';
        $this->ir($id);
    }

    public function avaliar(string $id): void
    {
        $r = $this->carregar($id);
        Security::verifyCsrf();
        if (!Relatorio::podeAvaliar($r)) Auth::negar();
        $aprovar    = ($_POST['acao'] ?? '') === 'aprovar';
        $comentario = Security::sanitize($_POST['comentario'] ?? '');

        if (!$aprovar && mb_strlen($comentario) < 5) {
            $_SESSION['flash_error'] = 'Explique o que precisa ser corrigido para devolver.';
            $this->ir((int) $r['id']);
        }
        $db   = Database::getInstance();
        // O código garante que se avalia exatamente a versão que estava na tela.
        $stmt = $db->prepare("
            UPDATE relatorios SET status = ?, aprovado_por = ?, aprovado_em = ?
            WHERE id = ? AND status = 'enviado' AND codigo = ?
        ");
        $stmt->execute([
            $aprovar ? 'aprovado' : 'devolvido', $aprovar ? Auth::id() : null, $aprovar ? date('Y-m-d H:i:s') : null,
            $r['id'], $_POST['codigo'] ?? '',
        ]);
        if (!$stmt->rowCount()) {
            $_SESSION['flash_error'] = 'O relatório mudou enquanto você avaliava. Confira a versão atual.';
            $this->ir((int) $r['id']);
        }
        Relatorio::registrarEvento((int) $r['id'], $aprovar ? 'aprovado' : 'devolvido', $comentario ?: null);
        Security::auditLog($aprovar ? 'aprovacao' : 'devolucao', 'relatorios', (int) $r['id']);

        if (!$aprovar && $r['enviado_por']) {
            require_once ROOT_PATH . '/app/helpers/Mailer.php';
            $u = $db->prepare("SELECT nome, email FROM usuarios WHERE id = ?");
            $u->execute([$r['enviado_por']]);
            if ($u = $u->fetch()) {
                Mailer::aviso($u['email'], $u['nome'], 'relatorio-devolvido', 'Relatório devolvido para correção',
                    "{$r['modelo_nome']}, " . Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim']) . "\n\n" . $comentario,
                    'Abrir relatório', APP_URL . '/relatorios/' . $r['id']);
            }
        }
        $_SESSION['flash_success'] = $aprovar ? 'Relatório aprovado.' : 'Relatório devolvido para correção.';
        $this->ir((int) $r['id']);
    }

    public function pdf(string $id): void
    {
        $r = $this->carregar($id);
        require_once ROOT_PATH . '/app/helpers/RelatorioPdf.php';
        $pdf = RelatorioPdf::gerar($r);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . RelatorioPdf::nomeArquivo($r) . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-cache');
        echo $pdf;
    }

    // ── Internos ────────────────────────────────────────────────────────────

    private function carregar(string $id): array
    {
        Auth::requireAuth();
        $r = Relatorio::buscar((int) $id);
        if (!$r) $this->sair('Relatório não encontrado.');
        if (!Relatorio::podeVer($r)) Auth::negar();
        return $r;
    }

    private function existentes(array $modeloIds): array
    {
        [$w, $p] = Escopo::whereIn($modeloIds, 'modelo_id');
        $stmt = Database::getInstance()->prepare("SELECT id, chave, status, enviado_em, aprovado_em, nucleo_id, projeto_id, enviado_por FROM relatorios WHERE $w");
        $stmt->execute($p);
        return array_column($stmt->fetchAll(), null, 'chave');
    }

    private function ir(int $id): never
    {
        header('Location: ' . APP_URL . '/relatorios/' . $id);
        exit;
    }

    private function sair(string $msg): never
    {
        $_SESSION['flash_error'] = $msg;
        header('Location: ' . APP_URL . '/relatorios');
        exit;
    }
}
