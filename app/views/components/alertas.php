<?php
require_once ROOT_PATH . '/app/helpers/Alertas.php';
if ($_alertas = Alertas::lista((int) Auth::id())): ?>
<details class="card mb-6" <?= count($_alertas) <= 5 ? 'open' : '' ?>>
  <summary class="card-header" style="cursor:pointer"><strong>Prazos que precisam de atenção (<?= count($_alertas) ?>)</strong></summary>
  <div class="card-body" style="padding-top:.25rem;padding-bottom:.25rem">
    <?php foreach ($_alertas as $_a): ?>
      <a href="<?= Security::esc(APP_URL . $_a['url']) ?>" class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.625rem 0;border-bottom:1px solid var(--cinza-borda);color:inherit;text-decoration:none">
        <span><?= Security::esc($_a['texto']) ?></span><span class="badge <?= $_a['dias'] < 0 ? 'badge-vermelho' : 'badge-amarelo' ?>"><?= Alertas::quando($_a['dias']) ?></span></a>
    <?php endforeach; ?>
  </div>
</details>
<?php endif; ?>
