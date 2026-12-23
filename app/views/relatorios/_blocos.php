<?php
/** Mostra os blocos de Relatorio::blocos() na tela. Espera $blocos. */
foreach ($blocos as $b): switch ($b[0]):
  case 'campos': ?>
    <dl class="campos">
      <?php foreach ($b[1] as [$rotulo, $valor]): ?>
        <div><dt><?= Security::esc($rotulo) ?></dt><dd><?= Security::esc($valor) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  <?php break; case 'tabela': ?>
    <div class="table-wrap mb-3">
      <table class="responsive-table">
        <thead><tr><?php foreach ($b[1] as $c): ?><th><?= Security::esc($c) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($b[2] as $l): ?>
            <tr><?php foreach ($l as $i => $v): ?><td data-label="<?= Security::esc($b[1][$i]) ?>"<?= $i ? '' : ' data-primary' ?>><?= Security::esc($v === '' ? '—' : $v) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php break; case 'subtitulo': ?>
    <h3 class="subtitulo"><?= Security::esc($b[1]) ?></h3>
  <?php break; case 'texto': ?>
    <p class="pre mb-3"><?= Security::esc($b[1]) ?></p>
  <?php break; case 'nota': ?>
    <p class="text-sm text-muted mb-2"><?= Security::esc($b[1]) ?></p>
  <?php break; case 'fotos': ?>
    <div class="fotos-grade">
      <?php foreach ($b[1] as $f): $url = APP_URL . '/uploads/'; ?>
        <figure>
          <a href="<?= Security::esc($url . ($f['arquivo_original'] ?: $f['arquivo_path'])) ?>" target="_blank" rel="noopener"><img loading="lazy" src="<?= Security::esc($url . $f['arquivo_path']) ?>" alt="<?= Security::esc($f['legenda']) ?>"></a>
          <figcaption><?= Security::esc($f['legenda']) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
<?php endswitch; endforeach; ?>
