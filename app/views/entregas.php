<?php
$pageTitle  = 'Uniformes e materiais';
$activePage = 'entregas';
$recebeu = [];
foreach ($entregas as $e) $recebeu[$e['aluno_id']][] = $e['item'] . ($e['tamanho'] ? ' ' . $e['tamanho'] : '');
ob_start();
?>
<div class="page-header"><h1 class="page-title">Uniformes e materiais</h1><p class="page-desc">Quem recebeu o quê, e quando</p></div>
<?php if (!$nucleo): ?><div class="card"><div class="empty-state"><p>Nenhum núcleo no seu acesso.</p></div></div><?php else: ?>
<?php if (count($nucleos) > 1): ?><form method="GET" class="mb-4" style="max-width:460px"><label class="form-label" for="nucleo">Núcleo</label><select id="nucleo" name="nucleo" class="form-control" onchange="this.form.submit()"><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= $n['id'] === $nucleo['id'] ? 'selected' : '' ?>><?= Security::esc($n['projeto'] . ': ' . $n['nome']) ?></option><?php endforeach; ?></select></form><?php endif; ?>

<form method="POST" action="<?= Security::esc(APP_URL) ?>/entregas" class="card mb-6"><div class="card-header"><strong>Registrar entrega</strong></div><div class="card-body">
  <?= Security::csrfField() ?><input type="hidden" name="nucleo_id" value="<?= $nucleo['id'] ?>">
  <div class="grid grid-3">
    <div class="form-group"><label class="form-label" for="item">Item</label><input id="item" name="item" class="form-control" maxlength="120" required list="itens" placeholder="Ex: camiseta"><datalist id="itens"><?php foreach ($itens as $i => $_): ?><option value="<?= Security::esc($i) ?>"><?php endforeach; ?></datalist></div>
    <div class="form-group"><label class="form-label" for="data">Data</label><input type="date" id="data" name="data_entrega" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group"><label class="form-label" for="qtd">Quantidade por pessoa</label><input type="number" id="qtd" name="quantidade" min="1" max="99" value="1" class="form-control"></div>
  </div>
  <?php if (!$alunos): ?><p class="text-muted">Nenhum aluno ativo neste núcleo.</p><?php endif; ?>
  <?php foreach ($alunos as $a): ?>
    <div class="flex items-center gap-3" style="justify-content:space-between;padding:.375rem 0;border-bottom:1px solid var(--cinza-borda)">
      <label style="flex:1"><input type="checkbox" name="alunos[]" value="<?= $a['id'] ?>"> <?= Security::esc($a['nome']) ?><?php if (isset($recebeu[$a['id']])): ?><div class="text-xs text-muted">Já recebeu: <?= Security::esc(implode(', ', $recebeu[$a['id']])) ?></div><?php endif; ?></label>
      <input name="tamanho[<?= $a['id'] ?>]" class="form-control" style="width:100px" maxlength="20" placeholder="Tamanho" aria-label="Tamanho de <?= Security::esc($a['nome']) ?>">
    </div>
  <?php endforeach; ?>
  <button class="btn btn-primary mt-4" type="submit">Registrar entrega</button>
</div></form>

<?php if ($entregas): ?><div class="card"><div class="card-header"><strong>Entregues</strong> <span class="text-sm text-muted"><?= Security::esc(implode(', ', array_map(fn($i, $q) => "$q $i", array_keys($itens), $itens))) ?></span></div>
<div class="table-wrap"><table class="responsive-table"><thead><tr><th>Data</th><th>Aluno</th><th>Item</th><th>Registrado por</th><th></th></tr></thead><tbody>
  <?php foreach ($entregas as $e): ?><tr><td data-label="Data"><?= date('d/m/Y', strtotime($e['data_entrega'])) ?></td><td data-label="Aluno" data-primary><?= Security::esc($e['aluno']) ?></td><td data-label="Item"><?= Security::esc(($e['quantidade'] > 1 ? $e['quantidade'] . ' ' : '') . $e['item'] . ($e['tamanho'] ? ', ' . $e['tamanho'] : '')) ?></td><td data-label="Registrado por"><?= Security::esc($e['por']) ?></td>
  <td data-actions style="text-align:right"><form method="POST" action="<?= Security::esc(APP_URL) ?>/entregas/<?= $e['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="Excluir esta entrega?">Excluir</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div><?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
