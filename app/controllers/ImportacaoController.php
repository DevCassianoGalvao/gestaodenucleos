<?php

require_once ROOT_PATH . '/app/helpers/Importacao.php';
require_once ROOT_PATH . '/app/helpers/Upload.php';

/** Importar planilhas: baixar o modelo, enviar, conferir, confirmar e, se preciso, desfazer. */
class ImportacaoController
{
    private const MAX_ARQUIVO = 10 * 1024 * 1024;
    /** O que a pessoa pode escolher na tela para não repetir em toda linha. */
    private const PADRAO = ['nucleos' => 'projeto', 'relatorios' => 'projeto', 'equipe' => 'nucleo', 'alunos' => 'nucleo', 'horarios' => 'nucleo', 'aulas' => 'nucleo'];

    public function index(): void
    {
        Auth::requireAuth();
        $tipos = ImportacaoModelo::permitidos() ?: Auth::negar();
        $db = Database::getInstance();
        $this->faxina($db);
        $super = Escopo::isSuperAdmin((int) Auth::id());
        $stmt  = $db->prepare("SELECT i.id, i.tipo, i.arquivo_nome, i.status, i.resumo, i.criado_em, i.concluido_em, u.nome AS quem FROM importacoes i JOIN usuarios u ON u.id = i.usuario_id
            WHERE i.status <> 'conferencia' " . ($super ? '' : 'AND i.usuario_id = ?') . ' ORDER BY i.id DESC LIMIT 20');
        $stmt->execute($super ? [] : [Auth::id()]);
        $ultimas = $stmt->fetchAll();
        require ROOT_PATH . '/app/views/importar/index.php';
    }

    public function form(string $tipo): void
    {
        [$titulo, $icone, $sobre, $artigo] = $this->tipo($tipo);
        $imp     = $this->importacao([]);
        $campo   = self::PADRAO[$tipo] ?? null;
        $opcoes  = [];
        if ($campo === 'projeto') foreach ($imp->projetos() as $p) $opcoes[$p['id']] = $p['nome'];
        if ($campo === 'nucleo') {
            $nomes = array_count_values(array_column($imp->nucleos(), 'nome'));
            foreach ($imp->nucleos() as $n) $opcoes[$n['id']] = $n['nome'] . ($nomes[$n['nome']] > 1 ? " ({$n['municipio']})" : '') . ($n['status'] === 'inativo' ? ' (encerrado)' : '');
        }
        asort($opcoes);
        $escolhido = (int) ($_GET[$campo ?? ''] ?? 0);
        $colunas = [];
        foreach (ImportacaoModelo::abas($tipo) as $aba) $colunas[$aba] = ImportacaoModelo::colunas($aba);
        $textoIa = ImportacaoModelo::textoIa($tipo);
        $limite  = min(self::MAX_ARQUIVO, Upload::limites()['arquivo']);
        require ROOT_PATH . '/app/views/importar/form.php';
    }

    public function modelo(string $tipo): void
    {
        $titulo = $this->tipo($tipo)[0];
        ImportacaoModelo::modelo($tipo, $this->importacao([])->nomes())->download('Modelo - ' . $titulo . '.xlsx');
    }

    public function enviar(string $tipo): void
    {
        $this->tipo($tipo);
        Security::verifyCsrf();
        $volta  = '/importar/' . $tipo;
        $campo  = self::PADRAO[$tipo] ?? null;
        $padrao = $campo && (int) ($_POST[$campo] ?? 0) ? [$campo => (int) $_POST[$campo]] : [];
        if ($padrao) $volta .= "?$campo={$padrao[$campo]}";

        $f = $_FILES['planilha'] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) $this->sair($volta, 'Escolha a planilha antes de enviar.');
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > self::MAX_ARQUIVO) $this->sair($volta, 'A planilha é grande demais. O limite é 10 MB. Tire fotos e cores ou divida em duas.');
        if ($f['error'] !== UPLOAD_ERR_OK) $this->sair($volta, 'O envio falhou no caminho. Tente de novo.');

        set_time_limit(300);
        $db = Database::getInstance();
        try {
            $lido = ImportacaoModelo::ler($f['tmp_name'], $f['name'], $tipo);
        } catch (RuntimeException $e) {
            $this->sair($volta, $e->getMessage());
        }
        $r = $this->rodar($db, $lido['abas'], $padrao, false);
        if (!$r) $this->sair($volta, 'Não consegui conferir esta planilha. Baixe o modelo, copie os dados para ele e envie de novo.');

        $this->faxina($db);
        $db->prepare('INSERT INTO importacoes (usuario_id, tipo, arquivo_nome, padrao, dados, resumo) VALUES (?, ?, ?, ?, ?, ?)')
           ->execute([Auth::id(), $tipo, mb_substr(Security::sanitize($f['name']), 0, 200), json_encode($padrao), json_encode($lido['abas'], JSON_UNESCAPED_UNICODE), $this->resumo($r, $lido['avisos'])]);
        $this->ir('/importacao/' . $db->lastInsertId());
    }

    /** Conferência, antes de confirmar, e resultado, depois. */
    public function show(string $id): void
    {
        $i = $this->buscar((int) $id);
        [$titulo, , , $artigo] = ImportacaoModelo::TIPOS[$i['tipo']];
        $resumo = json_decode($i['resumo'], true);
        $abas   = $resumo['abas'];
        $novos  = array_sum(array_column($abas, 'novos'));
        $erros  = array_sum(array_column($abas, 'erros'));
        $existe = array_sum(array_column($abas, 'existe'));
        $senhas = $_SESSION['importacao_senhas'][$i['id']] ?? [];
        $padrao = json_decode((string) $i['padrao'], true) ?: [];
        $refazer = '/importar/' . $i['tipo'] . ($padrao ? '?' . http_build_query($padrao) : '');
        require ROOT_PATH . '/app/views/importar/show.php';
    }

    public function confirmar(string $id): void
    {
        $i = $this->buscar((int) $id);
        Security::verifyCsrf();
        $this->tipo($i['tipo']);
        if ($i['status'] !== 'conferencia' || (int) $i['usuario_id'] !== (int) Auth::id()) $this->ir('/importacao/' . $i['id']);
        set_time_limit(300);
        $db = Database::getInstance();
        $r  = $this->rodar($db, json_decode($i['dados'], true), json_decode((string) $i['padrao'], true) ?: [], true, $i);
        if (!$r) $this->sair('/importacao/' . $i['id'], 'Não foi possível gravar. Nada foi importado. Tente de novo.');
        if ($r['senhas']) $_SESSION['importacao_senhas'][$i['id']] = $r['senhas'];
        Security::auditLog('importacao', 'importacoes', $i['id'], null, array_map('count', $r['criados']));
        $_SESSION['flash_success'] = 'Importação concluída.';
        $this->ir('/importacao/' . $i['id']);
    }

    public function desfazer(string $id): void
    {
        $i = $this->buscar((int) $id);
        Security::verifyCsrf();
        if ($i['status'] !== 'concluida') $this->ir('/importacao/' . $i['id']);
        set_time_limit(300);
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $motivo = Importacao::desfazer($db, json_decode((string) $i['criados'], true) ?: []);
            if (!$motivo) {
                $resumo = json_decode($i['resumo'], true);
                foreach ($resumo['abas'] as &$a) $a['linhas'] = [];
                $db->prepare("UPDATE importacoes SET status = 'desfeita', criados = NULL, resumo = ? WHERE id = ?")->execute([json_encode($resumo, JSON_UNESCAPED_UNICODE), $i['id']]);
                $db->commit();
            } else {
                $db->rollBack();
            }
        } catch (Throwable $e) {
            $db->rollBack();
            error_log('[Importacao] desfazer: ' . $e->getMessage());
            $motivo = 'Os dados já estão em uso no sistema. Corrija ou inative direto no cadastro.';
        }
        if ($motivo) $this->sair('/importacao/' . $i['id'], 'Não dá para desfazer. ' . $motivo);
        unset($_SESSION['importacao_senhas'][$i['id']]);
        Security::auditLog('importacao_desfeita', 'importacoes', $i['id']);
        $_SESSION['flash_success'] = 'Importação desfeita. Tudo o que ela criou foi apagado.';
        $this->ir('/importar');
    }

    /** Lista com as senhas provisórias. Só existe na sessão de quem importou. */
    public function senhas(string $id): void
    {
        $i = $this->buscar((int) $id);
        $senhas = $_SESSION['importacao_senhas'][$i['id']] ?? [];
        if (!$senhas) $this->sair('/importacao/' . $i['id'], 'As senhas só aparecem logo depois da importação. Para criar outra, edite a pessoa em Equipe.');
        (new XlsxWriter())->addSheet('Senhas', ['Nome', 'E-mail', 'Senha provisória'], array_map(fn($s) => [$s['nome'], $s['email'], $s['senha']], $senhas), [34, 34, 20])->download('Senhas provisorias.xlsx');
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    /** Conferir ($gravar falso) roda igual e desfaz tudo no fim. */
    private function rodar(PDO $db, array $abas, array $padrao, bool $gravar, ?array $i = null): ?array
    {
        $db->beginTransaction();
        try {
            if ($gravar) {
                // Dois toques no botão não importam duas vezes.
                $st = $db->prepare("UPDATE importacoes SET status = 'concluida', concluido_em = NOW(), dados = NULL WHERE id = ? AND status = 'conferencia'");
                $st->execute([$i['id']]);
                if (!$st->rowCount()) { $db->rollBack(); $this->ir('/importacao/' . $i['id']); }
            }
            $r = (new Importacao($db, (int) Auth::id(), $padrao, $gravar))->executar($abas);
            if (!$gravar) { $db->rollBack(); return $r; }
            $avisos = json_decode($i['resumo'], true)['avisos'] ?? [];
            $db->prepare('UPDATE importacoes SET resumo = ?, criados = ? WHERE id = ?')->execute([$this->resumo($r, $avisos), json_encode($r['criados']), $i['id']]);
            $db->commit();
            return $r;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('[Importacao] ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
            return null;
        }
    }

    /** O que vai para a tela: linhas com o mesmo recado aparecem juntas. */
    private function resumo(array $r, array $avisos): string
    {
        foreach ($r['abas'] as &$a) {
            $a += ['recados' => []];
            foreach ($a['linhas'] as [$n, $sit, $texto, $msgs]) {
                foreach ($msgs as $m) {
                    $k = $sit === 'erro' ? 'erro' : 'aviso';
                    $a['recados'][$k][$m]['n'] = ($a['recados'][$k][$m]['n'] ?? 0) + 1;
                    if ($a['recados'][$k][$m]['n'] <= 30) $a['recados'][$k][$m]['linhas'][] = [$n, $texto];
                }
            }
            $a['linhas'] = array_slice(array_values(array_filter($a['linhas'], fn($l) => $l[1] !== 'erro')), 0, 1000);
            foreach ($a['linhas'] as &$l) $l = array_slice($l, 0, 3);
        }
        return json_encode(['abas' => $r['abas'], 'avisos' => $avisos], JSON_UNESCAPED_UNICODE);
    }

    private function tipo(string $tipo): array
    {
        Auth::requireAuth();
        if (!isset(ImportacaoModelo::TIPOS[$tipo]) || !ImportacaoModelo::pode($tipo)) Auth::negar();
        return ImportacaoModelo::TIPOS[$tipo];
    }

    private function importacao(array $padrao): Importacao
    {
        return new Importacao(Database::getInstance(), (int) Auth::id(), $padrao, false);
    }

    private function buscar(int $id): array
    {
        Auth::requireAuth();
        $stmt = Database::getInstance()->prepare('SELECT * FROM importacoes WHERE id = ?');
        $stmt->execute([$id]);
        $i = $stmt->fetch();
        if (!$i || ((int) $i['usuario_id'] !== (int) Auth::id() && !Escopo::isSuperAdmin((int) Auth::id()))) Auth::negar();
        return $i;
    }

    /** Planilha enviada e não confirmada tem dados de pessoas: some depois de um dia. */
    private function faxina(PDO $db): void
    {
        $db->exec("DELETE FROM importacoes WHERE status = 'conferencia' AND criado_em < NOW() - INTERVAL 1 DAY");
    }

    private function sair(string $url, string $erro): never
    {
        $_SESSION['flash_error'] = $erro;
        $this->ir($url);
    }

    private function ir(string $url): never
    {
        header('Location: ' . APP_URL . $url);
        exit;
    }
}
