<?php

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
require_once ROOT_PATH . '/app/helpers/Relatorio.php';

/**
 * Prestação de contas por termo: consolidado do período, metas, situação dos
 * relatórios e o pacote de documentos para o concedente.
 */
class AdminPrestacaoContasController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        Permissao::requer('prestacao_contas.visualizar');
        $db = Database::getInstance();

        $projetoIds = Escopo::projetosPermitidos(Auth::id());
        $termos = [];
        if ($projetoIds) {
            [$w, $p] = Escopo::whereIn($projetoIds, 't.projeto_id');
            $stmt = $db->prepare("
                SELECT t.*, p.nome AS projeto_nome, i.nome AS instituto_nome
                FROM termos_fomento t
                JOIN projetos p ON p.id = t.projeto_id
                JOIN institutos i ON i.id = p.instituto_id
                WHERE $w
                ORDER BY t.status = 'ativo' DESC, t.criado_em DESC
            ");
            $stmt->execute($p);
            $termos = $stmt->fetchAll();
        }

        $data = compact('termos');
        require_once ROOT_PATH . '/app/views/admin/prestacao_contas/index.php';
    }

    public function consolidado(string $termoId): void
    {
        [$termo, $inicio, $fim] = $this->abrirTermo((int) $termoId);
        $db    = Database::getInstance();
        $uid   = (int) Auth::id();
        $pid   = (int) $termo['projeto_id'];
        $todos = Relatorio::nucleosDoProjeto($pid, $inicio, $fim);
        $dados = RelatorioDados::calcular($db, array_values(array_intersect($todos, Escopo::nucleosPermitidos($uid))), $inicio, $fim, false);

        // Metas do projeto só fazem sentido com todos os núcleos na conta.
        $inteiro = in_array($pid, Escopo::projetosInteiros($uid), true);
        $metas   = $inteiro ? Metas::comparar(Metas::doTermo((int) $termo['id']), $dados, true) : [];

        [$w, $p] = Escopo::whereIn(array_column($dados['nucleos'], 'id'), 'r.nucleo_id');
        $stmt = $db->prepare("
            SELECT r.id, r.status, r.periodo_inicio, r.periodo_fim, m.nome AS modelo, n.nome AS nucleo
            FROM relatorios r JOIN relatorio_modelos m ON m.id = r.modelo_id LEFT JOIN nucleos n ON n.id = r.nucleo_id
            WHERE r.projeto_id = ? AND r.periodo_fim BETWEEN ? AND ? AND ($w" . ($inteiro ? ' OR r.nucleo_id IS NULL' : '') . ")
            ORDER BY r.periodo_inicio DESC, r.nucleo_id IS NULL DESC, n.nome
        ");
        $stmt->execute(array_merge([$pid, $inicio, $fim], $p));
        $relatorios = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT * FROM termo_fomento_anexos WHERE termo_fomento_id = ? ORDER BY criado_em DESC");
        $stmt->execute([$termo['id']]);
        $anexos = $stmt->fetchAll();

        Security::auditLog('visualizacao', 'prestacao_contas', (int) $termo['id']);
        $data = compact('termo', 'dados', 'metas', 'relatorios', 'anexos', 'inicio', 'fim', 'inteiro');
        require_once ROOT_PATH . '/app/views/admin/prestacao_contas/consolidado.php';
    }

    /** ZIP para o concedente: anexos do termo, relatórios aprovados, planilhas e fotos originais. */
    public function pacote(string $termoId): void
    {
        [$termo, $inicio, $fim] = $this->abrirTermo((int) $termoId);
        $pid = (int) $termo['projeto_id'];
        $uid = (int) Auth::id();
        if (!in_array($pid, Escopo::projetosInteiros($uid), true)) Auth::negar();
        require_once ROOT_PATH . '/app/helpers/RelatorioPdf.php';
        require_once ROOT_PATH . '/app/helpers/Prestacao.php';
        $db = Database::getInstance();
        session_write_close();
        @set_time_limit(600);

        $tmp = tempnam(sys_get_temp_dir(), 'pct');
        register_shutdown_function(fn() => @unlink($tmp));
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Não foi possível criar o pacote.');
        $nome  = fn(string $s) => trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s)), '-') ?: 'sem-nome';
        $avisos = [];
        $arquivo = function (string $path, string $destino) use ($zip, &$avisos): void {
            if (!is_file(UPLOAD_PATH . '/' . $path)) { $avisos[] = "Arquivo não encontrado no servidor: $destino"; return; }
            $zip->addFile(UPLOAD_PATH . '/' . $path, $destino);
            $zip->setCompressionName($destino, ZipArchive::CM_STORE);
        };

        $stmt = $db->prepare("SELECT * FROM termo_fomento_anexos WHERE termo_fomento_id = ? ORDER BY id");
        $stmt->execute([$termo['id']]);
        foreach ($stmt->fetchAll() as $i => $a) $arquivo($a['arquivo_path'], '1-termo/' . sprintf('%02d-', $i + 1) . $nome(pathinfo($a['nome_arquivo'], PATHINFO_FILENAME)) . '.pdf');

        $stmt = $db->prepare("SELECT id, status, nucleo_id FROM relatorios WHERE projeto_id = ? AND periodo_fim BETWEEN ? AND ? ORDER BY periodo_inicio, nucleo_id");
        $stmt->execute([$pid, $inicio, $fim]);
        foreach ($stmt->fetchAll() as $x) {
            $r = Relatorio::buscar((int) $x['id']);
            if ($x['status'] !== 'aprovado') {
                $avisos[] = "Relatório não aprovado, fora do pacote: {$r['modelo_nome']}, " . ($r['nucleo_nome'] ?? 'projeto') . ', ' . Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim']);
                continue;
            }
            $zip->addFromString('2-relatorios/' . substr($r['periodo_inicio'], 0, 7) . '/' . $r['id'] . '-' . RelatorioPdf::nomeArquivo($r), RelatorioPdf::gerar($r));
            if (!$r['nucleo_id']) continue; // as fotos do consolidado já vêm dos núcleos
            foreach ($r['fotos'] as $lista) foreach ($lista as $f) {
                $orig = $f['arquivo_original'] ?: $f['arquivo_path'];
                $arquivo($orig, '4-fotos/' . $nome($r['nucleo_nome']) . '/' . substr($r['periodo_inicio'], 0, 7) . '/foto-' . $f['id'] . '.' . pathinfo($orig, PATHINFO_EXTENSION));
            }
        }

        $dados  = RelatorioDados::calcular($db, Relatorio::nucleosDoProjeto($pid, $inicio, $fim), $inicio, $fim);
        $resumo = [['Núcleo', 'Município', 'Inscritos', 'Participantes', 'Frequência (%)', 'Aulas previstas', 'Realizadas', 'Fora do cronograma', 'Justificadas', 'Canceladas', 'Sem registro', 'Horas', 'Fotos']];
        $aulas  = [['Núcleo', 'Data', 'Início', 'Fim', 'Professor', 'Situação', 'Presentes', 'Na lista', 'Check-in', 'Fotos', 'Lançada depois', 'Motivo']];
        foreach ($dados['nucleos'] as $n) {
            $resumo[] = [$n['nome'], $n['municipio'], $n['inscritos'], $n['participantes'], $n['frequencia'] ?? 'Sem registro', $n['previstas'], $n['realizadas'], $n['extras'], $n['justificadas'], $n['canceladas'], $n['sem_registro'] + count($n['lacunas']), str_replace('.', ',', (string) $n['horas']), $n['fotos']];
            if ($sem = $n['sem_registro'] + count($n['lacunas'])) $avisos[] = "{$n['nome']}: " . Texto::qtd($sem, 'aula', 'aulas') . " da grade sem registro no período.";
            foreach ($n['aulas'] as $a) {
                $aulas[] = [$n['nome'], date('d/m/Y', strtotime($a['data'])), substr((string) $a['inicio'], 0, 5), substr((string) $a['fim'], 0, 5), $a['professor'], Relatorio::STATUS_AULA[$a['status']], $a['presentes'], $a['lista'], $a['checkin'], $a['fotos'], $a['posterior'] ? 'Sim' : 'Não', $a['motivo']];
            }
        }
        $zip->addFromString('3-planilhas/resumo-dos-nucleos.csv', Prestacao::csv($resumo));
        $zip->addFromString('3-planilhas/aulas.csv', Prestacao::csv($aulas));

        if (Permissao::has($uid, 'despesas.visualizar')) {
            require_once ROOT_PATH . '/app/controllers/AdminDespesasController.php';
            $desp = AdminDespesasController::doTermo((int) $termo['id'], $inicio, $fim);
            $zip->addFromString('3-planilhas/pagamentos.csv', Prestacao::csv(AdminDespesasController::planilha($desp)));
            foreach ($desp as $d) {
                $base = '5-pagamentos/' . ($d['data_pagamento'] ?: 'sem-data') . '-' . $d['id'] . '-' . $nome($d['favorecido']);
                foreach (['documento' => 'documento_path', 'comprovante' => 'comprovante_path'] as $k => $c) {
                    if ($d[$c]) $arquivo($d[$c], "$base-$k." . pathinfo($d[$c], PATHINFO_EXTENSION));
                    else $avisos[] = "Pagamento de {$d['favorecido']} ({$d['descricao']}): sem " . ($k === 'documento' ? 'RPA, nota ou recibo' : 'comprovante') . '.';
                }
            }
        }
        $zip->addFromString('LEIA-ME.txt', "\xEF\xBB\xBF" . str_replace("\n", "\r\n",
            "Prestação de contas: {$termo['projeto_nome']}\nTermo: " . ($termo['numero'] ?: '#' . $termo['id'])
            . "\nPeríodo: " . date('d/m/Y', strtotime($inicio)) . ' a ' . date('d/m/Y', strtotime($fim)) . "\nGerado em " . date('d/m/Y H:i')
            . "\n\nPendências encontradas ao gerar:\n" . ($avisos ? '- ' . implode("\n- ", $avisos) : 'nenhuma') . "\n"));
        $zip->close();

        Security::auditLog('exportacao', 'prestacao_contas', (int) $termo['id']);
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="prestacao-' . $nome($termo['projeto_nome']) . "-$inicio-a-$fim.zip\"");
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
    }

    /** @return array{0: array, 1: string, 2: string} termo com vigência atual, início e fim do período pedido */
    private function abrirTermo(int $id): array
    {
        Auth::requireAdminArea();
        Permissao::requer('prestacao_contas.visualizar');
        $stmt = Database::getInstance()->prepare("
            SELECT t.*, p.nome AS projeto_nome, i.nome AS instituto_nome
            FROM termos_fomento t JOIN projetos p ON p.id = t.projeto_id JOIN institutos i ON i.id = p.instituto_id WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        $termo = $stmt->fetch();
        if (!$termo) {
            $_SESSION['flash_error'] = 'Termo de fomento não encontrado.';
            header('Location: ' . APP_URL . '/admin/prestacao-contas');
            exit;
        }
        if (!Escopo::podeAcessarProjeto((int) Auth::id(), (int) $termo['projeto_id'])) Auth::negar();
        $termo = Metas::comAditivos($termo);

        $inicio = Metas::data($_GET['data_inicio'] ?? '') ?? $termo['data_inicio'] ?? date('Y-01-01');
        $fim    = Metas::data($_GET['data_fim'] ?? '') ?? min($termo['fim_vigente'] ?? date('Y-m-d'), date('Y-m-d'));
        if ($fim < $inicio) $fim = $inicio;
        return [$termo, $inicio, $fim];
    }
}
