<?php
$pageTitle  = 'Relatórios';
$activePage = 'relatorios_periodo';
ob_start();
?>
<div class="page-header">
  <h1 class="page-title">Relatórios</h1>
  <p class="page-desc"><?= Security::esc($nucleo['nome']) ?></p>
</div>
<?php require ROOT_PATH . '/app/views/components/seletor_nucleo.php'; ?>
<?php if (!$linhas): ?>
  <div class="card"><div class="empty-state"><p>Nenhum relatório configurado para este projeto ainda.</p></div></div>
<?php else: ?>
  <div class="card"><div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Período</th><th>Relatório</th><th>Prazo</th><th>Situação</th><th style="text-align:right">Ação</th></tr></thead>
    <tbody>
    <?php foreach ($linhas as $l): ?>
      <tr>
        <td data-label="Período" data-primary><?= Security::esc(ucfirst($l['periodo']['rotulo'])) ?></td>
        <td data-label="Relatório"><?= Security::esc($l['modelo']['nome']) ?></td>
        <td data-label="Prazo"><?= date('d/m/Y', strtotime($l['periodo']['limite'])) ?></td>
        <td data-label="Situação"><span class="badge <?= $l['situacao'][1] ?>"><?= $l['situacao'][0] ?></span></td>
        <td data-label="Ação" data-actions style="text-align:right"><?php $rel = $l['rel']; $modeloId = $l['modelo']['id']; $nucleoId = $nucleo['id']; $inicio = $l['periodo']['inicio']; $pode = true; require __DIR__ . '/_abrir.php'; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
