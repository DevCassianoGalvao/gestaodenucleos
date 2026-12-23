<?php
$pageTitle  = 'Prestação de Contas';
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
    <a href="<?= Security::esc(APP_URL) ?>/admin/prestacao-contas" class="text-sm text-muted" style="text-decoration:none">← Prestação de Contas</a>
    <h1 class="page-title" style="margin-top:.25rem">
      <?= $termo['numero'] ? Security::esc($termo['numero']) : 'Termo #' . $termo['id'] ?>
    </h1>
    <p class="page-desc"><?= Security::esc($termo['instituto_nome'] . ' — ' . $termo['projeto_nome']) ?></p>
  </div>
  <div class="flex gap-2 flex-wrap mt-4" style="align-items:center">
    <form method="GET" action="" class="flex gap-2 flex-wrap">
      <input type="date" name="data_inicio" value="<?= Security::esc($inicio) ?>" class="form-control" style="max-width:160px">
      <input type="date" name="data_fim" value="<?= Security::esc($fim) ?>" class="form-control" style="max-width:160px">
      <button type="submit" class="btn btn-outline">Recalcular período</button>
    </form>
    <button type="button" onclick="window.print()" class="btn btn-outline">Imprimir</button>
    <?php if ($inteiro): ?><a href="<?= Security::esc(APP_URL) ?>/admin/prestacao-contas/<?= $termo['id'] ?>/pacote?data_inicio=<?= $inicio ?>&amp;data_fim=<?= $fim ?>" class="btn btn-primary">Baixar pacote (ZIP)</a><?php endif; ?>
  </div>
</div>

<p class="text-sm text-muted mb-4">Período consolidado: <strong><?= date('d/m/Y', strtotime($inicio)) ?></strong> a <strong><?= date('d/m/Y', strtotime($fim)) ?></strong></p>

<div class="grid grid-4 mb-6">
  <?php foreach ([
    ['Inscritos', $t['inscritos']], ['Frequência média', $t['frequencia'] === null ? 'Sem registro' : $t['frequencia'] . '%'],
    ['Aulas realizadas', RelatorioDados::aulas($t)], ['Sem registro', $t['sem_registro'] + count($t['lacunas'])],
    ['Justificadas', $t['justificadas']], ['Canceladas', $t['canceladas']], ['Atividades', $t['atividades']], ['Fotos', $t['fotos']],
  ] as [$rot, $val]): ?><div class="stat-card"><div class="stat-label"><?= $rot ?></div><div class="stat-value" <?= is_string($val) && strlen($val) > 8 ? 'style="font-size:1.25rem;line-height:1.6"' : '' ?>><?= $val ?></div></div><?php endforeach; ?>
</div>

<?php if ($inteiro): ?>
<div class="card mb-6">
  <div class="card-header"><strong>Metas</strong></div>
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
  <div class="card-header"><strong>Por núcleo</strong></div>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Núcleo</th><th>Inscritos</th><th>Frequência</th><th>Aulas</th><th>Sem registro</th><th>Justificadas</th><th>Canceladas</th><th>Fotos</th></tr></thead><tbody>
    <?php foreach ($nucleos as $n): ?><tr>
      <td data-label="Núcleo" data-primary><?= Security::esc($n['nome']) ?> <span class="text-xs text-muted">(<?= Security::esc($n['municipio']) ?>)</span></td>
      <td data-label="Inscritos"><?= $n['inscritos'] ?></td><td data-label="Frequência"><?= $n['frequencia'] === null ? 'Sem registro' : $n['frequencia'] . '%' ?></td>
      <td data-label="Aulas"><?= RelatorioDados::aulas($n) ?></td><td data-label="Sem registro"><?= $n['sem_registro'] + count($n['lacunas']) ?></td>
      <td data-label="Justificadas"><?= $n['justificadas'] ?></td><td data-label="Canceladas"><?= $n['canceladas'] ?></td><td data-label="Fotos"><?= $n['fotos'] ?></td>
    </tr><?php endforeach; ?></tbody></table></div>
</div>

<?php if ($t['lacunas']): ?><p class="text-sm text-muted mb-6">"Sem registro" inclui <?= count($t['lacunas']) ?> dia(s) da grade de horários atual em que nada foi lançado, em período anterior ao uso do sistema.</p><?php endif; ?>

<div class="card mb-6">
  <div class="card-header"><strong>Relatórios do período</strong></div>
  <?php if (!$relatorios): ?><div class="card-body text-muted">Nenhum relatório iniciado neste período.</div><?php else: ?>
  <div class="table-wrap"><table class="responsive-table"><thead><tr><th>Período</th><th>Relatório</th><th>Situação</th><th class="no-print"></th></tr></thead><tbody>
    <?php foreach ($relatorios as $r): ?><tr>
      <td data-label="Período" data-primary><?= Security::esc(ucfirst(Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim']))) ?></td>
      <td data-label="Relatório"><?= Security::esc($r['modelo'] . ($r['nucleo'] ? ', ' . $r['nucleo'] : '')) ?></td>
      <td data-label="Situação"><span class="badge <?= Relatorio::STATUS[$r['status']][1] ?>"><?= Relatorio::STATUS[$r['status']][0] ?></span></td>
      <td class="no-print" data-actions style="text-align:right"><a class="btn btn-outline btn-sm" href="<?= Security::esc(APP_URL) ?>/relatorios/<?= $r['id'] ?>">Abrir</a></td>
    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><span style="font-weight:700;font-size:.9rem">Documentos do termo</span></div>
  <div class="card-body">
    <?php if (empty($anexos)): ?>
      <p class="text-sm text-muted" style="margin:0">Nenhum documento anexado a este termo ainda.</p>
    <?php else: ?>
      <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.5rem">
        <?php foreach ($anexos as $a): ?>
          <li>
            <a href="<?= Security::esc(APP_URL . '/uploads/' . $a['arquivo_path']) ?>" target="_blank" rel="noopener" class="text-sm" style="display:flex;align-items:center;gap:.4rem">
              <i data-lucide="paperclip" style="width:14px;height:14px"></i>
              <?= Security::esc($a['nome_arquivo']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<style>
  @media print {
    .no-print, .sidebar, .top-bar { display: none !important; }
    .main-content { margin: 0 !important; }
  }
</style>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
