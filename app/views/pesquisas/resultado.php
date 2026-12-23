<?php
$pageTitle  = $q['titulo'];
$activePage = 'pesquisas';
$total = count($respostas);
$dec   = fn($v) => number_format($v, 1, ',', '');
ob_start();
?>
<div class="page-header"><a class="text-sm" href="<?= Security::esc(APP_URL) ?>/admin/pesquisas">Voltar às pesquisas</a><h1 class="page-title"><?= Security::esc($q['titulo']) ?></h1><p class="page-desc"><?= Security::esc($q['projeto']) ?> · <?= $total ?> resposta(s)</p></div>
<?php if (!$total): ?><div class="card"><div class="empty-state"><p>Ainda não há respostas.</p></div></div><?php else: ?>
<div class="card mb-6"><div class="card-header"><strong>Nota média por pergunta (de 1 a 5)</strong></div><div class="card-body">
  <?php foreach ($perguntas as $i => $p): $m = $soma[$i] / $total; ?>
  <div style="padding:.5rem 0"><div class="flex gap-3" style="justify-content:space-between"><span><?= Security::esc($p) ?></span><strong><?= $dec($m) ?></strong></div>
    <div style="height:8px;border-radius:4px;background:var(--cinza-borda);margin-top:.375rem"><div style="height:8px;border-radius:4px;background:var(--azul-medio);width:<?= round($m * 20) ?>%"></div></div></div>
  <?php endforeach; ?></div></div>
<div class="card mb-6"><div class="card-header"><strong>Por núcleo</strong></div><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Núcleo</th><th>Respostas</th><th>Nota média</th></tr></thead><tbody>
  <?php foreach ($porNucleo as $n => $ms): ?><tr><td data-label="Núcleo" data-primary><?= Security::esc($n) ?></td><td data-label="Respostas"><?= count($ms) ?></td><td data-label="Nota média"><?= $dec(array_sum($ms) / count($ms)) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php if ($coment = array_filter($respostas, fn($r) => $r['comentario'])): ?><div class="card"><div class="card-header"><strong>Comentários (<?= count($coment) ?>)</strong></div><div class="card-body">
  <?php foreach ($coment as $r): ?><div style="padding:.5rem 0;border-bottom:1px solid var(--cinza-borda)"><?= nl2br(Security::esc($r['comentario'])) ?><div class="text-xs text-muted"><?= Security::esc($r['nucleo']) ?>, <?= date('d/m/Y', strtotime($r['criado_em'])) ?></div></div><?php endforeach; ?></div></div><?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
