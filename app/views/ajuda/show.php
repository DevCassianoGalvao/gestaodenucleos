<?php
$pageTitle  = $artigo['titulo'];
$activePage = 'ajuda';
$a = $artigo;
ob_start();
?>
<div class="page-header">
  <a class="voltar" href="<?= Security::esc(APP_URL) ?>/ajuda"><?= Icone::svg('arrow-left') ?> Central de ajuda</a>
  <h1 class="page-title"><?= Security::esc($a['titulo']) ?></h1>
  <?php if (!empty($a['orienta'])): ?><p class="page-desc"><?= $a['orienta'] ?>. Use para orientar a pessoa.</p><?php endif; ?>
</div>
<div class="responsive-split">
  <article class="card"><div class="card-body ajuda-artigo"><?php require __DIR__ . '/_artigo.php'; ?></div></article>
  <?php if ($outros): ?>
  <section class="card">
    <div class="card-header"><h2 class="card-title"><?= $categoria[0] ?></h2></div>
    <div class="card-body corpo-lista"><?php foreach ($outros as $slug => $o): ?><a class="ajuda-link" href="<?= Security::esc(APP_URL . '/ajuda/' . $slug) ?>"><?= Security::esc($o['titulo']) ?><?= Icone::svg('caret-right') ?></a><?php endforeach; ?></div>
  </section>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
