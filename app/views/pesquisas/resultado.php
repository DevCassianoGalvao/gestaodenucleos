<?php
$pageTitle  = $q['titulo'];
$activePage = 'pesquisas';
$total = count($respostas);
$dec   = fn($v) => number_format($v, 1, ',', '');
ob_start();
?>
<div class="page-header"><a class="voltar" href="<?= Security::esc(APP_URL) ?>/admin/pesquisas"><?= Icone::svg('arrow-left') ?> Pesquisas</a><h1 class="page-title"><?= Security::esc($q['titulo']) ?></h1><p class="page-desc"><?= Security::esc($q['projeto']) ?> · <?= Texto::qtd($total, 'resposta', 'respostas') ?></p></div>
<?php if (!$total): ?><div class="card"><div class="empty-state"><p>Ainda não há respostas.</p></div></div><?php else: ?>
<div class="card mb-6"><div class="card-header"><h2 class="card-title">Nota média por pergunta (de 1 a 5)</h2></div><div class="card-body">
  <?php foreach ($perguntas as $i => $p): $m = $soma[$i] / $total; ?>
  <div class="corpo-lista"><div class="flex gap-3 justify-between"><span><?= Security::esc($p) ?></span><strong><?= $dec($m) ?></strong></div>
    <div class="health-bar-track mt-2"><div class="health-bar-fill" style="width:<?= round($m * 20) ?>%"></div></div></div>
  <?php endforeach; ?></div></div>
<div class="card mb-6"><div class="card-header"><h2 class="card-title">Por núcleo</h2></div><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Núcleo</th><th>Respostas</th><th>Nota média</th></tr></thead><tbody>
  <?php foreach ($porNucleo as $n => $ms): ?><tr><td data-label="Núcleo" data-primary><?= Security::esc($n) ?></td><td data-label="Respostas"><?= count($ms) ?></td><td data-label="Nota média"><?= $dec(array_sum($ms) / count($ms)) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php if ($coment = array_filter($respostas, fn($r) => $r['comentario'])): ?><div class="card"><div class="card-header"><h2 class="card-title">Comentários (<?= count($coment) ?>)</h2></div><div class="card-body">
  <?php foreach ($coment as $r): ?><div class="linha-bloco"><?= nl2br(Security::esc($r['comentario'])) ?><div class="text-xs text-muted"><?= Security::esc($r['nucleo']) ?>, <?= date('d/m/Y', strtotime($r['criado_em'])) ?></div></div><?php endforeach; ?></div></div><?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
