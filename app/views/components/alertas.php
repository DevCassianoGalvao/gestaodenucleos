<?php
require_once ROOT_PATH . '/app/helpers/Alertas.php';
$_linha = function (array $_a): void { ?>
  <a href="<?= Security::esc(APP_URL . $_a['url']) ?>" class="prazo">
    <span><?= Security::esc($_a['texto']) ?></span>
    <span class="badge <?= $_a['dias'] < 0 ? 'badge-vermelho' : 'badge-amarelo' ?>"><?= Icone::svg($_a['dias'] < 0 ? 'warning-circle' : 'clock') ?><?= Alertas::quando($_a['dias']) ?></span>
  </a>
<?php };
if ($_alertas = Alertas::lista((int) Auth::id())): ?>
<section class="card mb-6">
  <div class="card-header"><h2 class="card-title">Prazos que precisam de atenção</h2><span class="contagem"><?= count($_alertas) ?></span></div>
  <div class="card-body corpo-lista">
    <?php array_map($_linha, array_slice($_alertas, 0, 5)); ?>
    <?php if (count($_alertas) > 5): ?>
      <details class="mais"><summary>Ver mais <?= count($_alertas) - 5 ?></summary><?php array_map($_linha, array_slice($_alertas, 5)); ?></details>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
