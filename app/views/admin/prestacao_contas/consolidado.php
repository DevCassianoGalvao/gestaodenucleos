<?php
$pageTitle  = 'Termos e entregas';
$activePage = 'prestacao_contas';

$termo   = $data['termo']   ?? [];
$dados   = $data['dados'];
$nucleos = $dados['nucleos'];
$t       = $dados['total'];
$metas   = $data['metas'];
$relatorios = $data['relatorios'];
$inteiro = $data['inteiro'];
$anexos  = $data['anexos']  ?? [];
$inicio  = $data['inicio']  ?? '';
$fim     = $data['fim']     ?? '';

ob_start();
?>

<div class="page-header no-print">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/prestacao-contas" class="voltar"><?= Icone::svg('arrow-left') ?> Termos e entregas</a>
    <h1 class="page-title">
      <?= $termo['numero'] ? Security::esc($termo['numero']) : 'Termo #' . $termo['id'] ?>
    </h1>
    <p class="page-desc"><?= Security::esc($termo['instituto_nome'] . ' — ' . $termo['projeto_nome']) ?></p>
  </div>
  <div class="page-actions">
    <form method="GET" action="" class="search-form">
      <label class="campo-data"><span>De</span><input type="date" name="data_inicio" value="<?= Security::esc($inicio) ?>" class="form-control"></label>
      <label class="campo-data"><span>Até</span><input type="date" name="data_fim" value="<?= Security::esc($fim) ?>" class="form-control"></label>
      <button type="submit" class="btn btn-outline">Recalcular período</button>
    </form>
    <button type="button" onclick="window.print()" class="btn btn-outline">Imprimir</button>
    <?php if ($inteiro): ?><a href="<?= Security::esc(APP_URL) ?>/admin/prestacao-contas/<?= $termo['id'] ?>/pacote?data_inicio=<?= $inicio ?>&amp;data_fim=<?= $fim ?>" class="btn btn-primary">Baixar pacote (ZIP)</a><?php endif; ?>
  </div>
</div>

<p class="text-sm text-muted mb-4">Período consolidado: <strong><?= date('d/m/Y', strtotime($inicio)) ?></strong> a <strong><?= date('d/m/Y', strtotime($fim)) ?></strong></p>

<div class="grid grid-4 mb-6">
  <?php foreach ([
    ['Inscritos', $t['inscritos'], 'users'], ['Frequência média', $t['frequencia'] === null ? 'Sem registro' : $t['frequencia'] . '%', 'chart-line'],
    ['Aulas realizadas', RelatorioDados::aulas($t), 'calendar-check'], ['Sem registro', $t['sem_registro'] + count($t['lacunas']), 'warning-circle'],
    ['Justificadas', $t['justificadas'], 'file-text'], ['Canceladas', $t['canceladas'], 'calendar-x'], ['Atividades', $t['atividades'], 'notebook'], ['Fotos', $t['fotos'], 'image'],
  ] as [$rot, $val, $ic]): ?><div class="stat-card"><div class="stat-label"><?= Icone::svg($ic) ?><?= $rot ?></div><div class="stat-value<?= is_string($val) && strlen($val) > 8 ? ' medio' : '' ?>"><?= $val ?></div></div><?php endforeach; ?>
</div>

<?php if ($inteiro): ?>
<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Metas</h2></div>
  <?php if (!$metas): ?><div class="card-body text-muted">Nenhuma meta cadastrada. <a class="no-print" href="<?= Security::esc(APP_URL) ?>/admin/termos/<?= $termo['id'] ?>">Cadastrar metas</a></div><?php else: ?>
  <div class="table-wrap"><table class="responsive-table"><thead><tr><th>Meta</th><th>Previsto</th><th>Alcançado</th><th>Situação</th></tr></thead><tbody>
    <?php foreach ($metas as $m): ?><tr>
      <td data-label="Meta" data-primary><?= Security::esc($m['descricao']) ?></td><td data-label="Previsto"><?= Security::esc($m['previsto']) ?></td>
      <td data-label="Alcançado"><?= Security::esc($m['alcancado'] ?: 'Informado no relatório') ?></td>
      <td data-label="Situação"><?= $m['atingida'] === null ? '—' : '<span class="badge ' . ($m['atingida'] ? 'badge-verde">Atingida' : 'badge-amarelo">Não atingida') . '</span>' ?></td>
    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php endif; ?>

<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Por núcleo</h2></div>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Núcleo</th><th>Inscritos</th><th>Frequência</th><th>Aulas</th><th>Sem registro</th><th>Justificadas</th><th>Canceladas</th><th>Fotos</th></tr></thead><tbody>
    <?php foreach ($nucleos as $n): ?><tr>
      <td data-label="Núcleo" data-primary><?= Security::esc($n['nome']) ?> <span class="text-xs text-muted">(<?= Security::esc($n['municipio']) ?>)</span></td>
      <td data-label="Inscritos"><?= $n['inscritos'] ?></td><td data-label="Frequência"><?= $n['frequencia'] === null ? 'Sem registro' : $n['frequencia'] . '%' ?></td>
      <td data-label="Aulas"><?= RelatorioDados::aulas($n) ?></td><td data-label="Sem registro"><?= $n['sem_registro'] + count($n['lacunas']) ?></td>
      <td data-label="Justificadas"><?= $n['justificadas'] ?></td><td data-label="Canceladas"><?= $n['canceladas'] ?></td><td data-label="Fotos"><?= $n['fotos'] ?></td>
    </tr><?php endforeach; ?></tbody></table></div>
</div>

<?php if ($t['lacunas']): ?><p class="text-sm text-muted mb-6">"Sem registro" inclui <?= Texto::qtd(count($t['lacunas']), 'dia', 'dias') ?> da grade de horários atual em que nada foi lançado, em período anterior ao uso do sistema.</p><?php endif; ?>

<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Relatórios do período</h2></div>
  <?php if (!$relatorios): ?><div class="card-body text-muted">Nenhum relatório iniciado neste período.</div><?php else: ?>
  <div class="table-wrap"><table class="responsive-table"><thead><tr><th>Período</th><th>Relatório</th><th>Situação</th><th class="no-print"></th></tr></thead><tbody>
    <?php foreach ($relatorios as $r): ?><tr>
      <td data-label="Período" data-primary><?= Security::esc(ucfirst(Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim']))) ?></td>
      <td data-label="Relatório"><?= Security::esc($r['modelo'] . ($r['nucleo'] ? ', ' . $r['nucleo'] : '')) ?></td>
      <td data-label="Situação"><span class="badge <?= Relatorio::STATUS[$r['status']][1] ?>"><?= Relatorio::STATUS[$r['status']][0] ?></span></td>
      <td class="no-print ta-r" data-actions><a class="btn btn-outline btn-sm" href="<?= Security::esc(APP_URL) ?>/relatorios/<?= $r['id'] ?>">Abrir</a></td>
    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Documentos do termo</h2></div>
  <div class="card-body">
    <?php if (empty($anexos)): ?>
      <p class="text-sm text-muted m-0">Nenhum documento anexado a este termo ainda.</p>
    <?php else: ?>
      <ul class="lista-anexos">
        <?php foreach ($anexos as $a): ?>
          <li>
            <a href="<?= Security::esc(APP_URL . '/uploads/' . $a['arquivo_path']) ?>" target="_blank" rel="noopener" class="text-sm anexo">
              <?= Icone::svg('paperclip') ?>
              <?= Security::esc($a['nome_arquivo']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
