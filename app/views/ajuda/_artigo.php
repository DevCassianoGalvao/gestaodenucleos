<?php /** Miolo de um artigo. Espera $a. */ ?>
<p class="ajuda-resumo"><?= Ajuda::html($a['resumo']) ?></p>
<ol class="ajuda-passos">
  <?php foreach ($a['passos'] as $_p): ?><li><span><?= Ajuda::html($_p) ?></span></li><?php endforeach; ?>
</ol>
<?php if (!empty($a['dicas'])): ?>
<div class="ajuda-dicas">
  <?= Icone::svg('lightbulb') ?>
  <ul><?php foreach ($a['dicas'] as $_d): ?><li><?= Ajuda::html($_d) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>
<?php if (!empty($a['abrir']) && empty($a['orienta'])): ?>
<a href="<?= Security::esc(APP_URL . $a['abrir'][0]) ?>" class="btn btn-secondary mt-4"><?= Security::esc($a['abrir'][1]) ?><?= Icone::svg('arrow-right') ?></a>
<?php endif; ?>
