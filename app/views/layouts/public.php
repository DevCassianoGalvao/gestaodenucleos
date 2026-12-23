<?php $assetVersion = (string) filemtime(ROOT_PATH . '/public/assets/css/main.css'); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= Security::esc($pageTitle ?? APP_NAME) ?> — <?= Security::esc(APP_NAME) ?></title>
  <link rel="icon" href="<?= Security::esc(APP_URL) ?>/public/assets/favicon.svg" type="image/svg+xml">
  <link rel="preload" href="<?= Security::esc(APP_URL) ?>/public/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Security::esc(APP_URL) ?>/public/assets/css/main.css?v=<?= $assetVersion ?>">
</head>
<body>
<div class="publica">
  <main class="public-card">
    <?= $content ?? '' ?>
  </main>
</div>
</body>
</html>
