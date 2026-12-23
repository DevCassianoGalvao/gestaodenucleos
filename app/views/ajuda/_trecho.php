<?php $_primeiro = true; ?>
<?php if (!$daTela): ?><p class="mb-4">Ainda não há uma explicação só desta tela. Procure na central, que reúne todos os assuntos.</p><?php endif; ?>
<?php foreach ($daTela as $a): ?>
<details class="ajuda-item"<?= $_primeiro ? ' open' : '' ?>><summary><?= Security::esc($a['titulo']) ?><?= Icone::svg('caret-down') ?></summary><div><?php require __DIR__ . '/_artigo.php'; ?></div></details>
<?php $_primeiro = false; endforeach; ?>
<a href="<?= Security::esc(APP_URL) ?>/ajuda" class="btn btn-outline btn-full mt-4"><?= Icone::svg('lifebuoy') ?>Abrir a central de ajuda</a>
