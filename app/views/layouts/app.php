<?php $assetVersion = (string) max(filemtime(ROOT_PATH . '/public/assets/css/main.css'), filemtime(ROOT_PATH . '/public/assets/js/main.js')); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= Security::esc($pageTitle ?? 'Painel') ?> — <?= Security::esc(APP_NAME) ?></title>
  <link rel="preload" href="<?= Security::esc(APP_URL) ?>/public/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Security::esc(APP_URL) ?>/public/assets/css/main.css?v=<?= $assetVersion ?>">
  <?php if (!empty($extraCss)): ?>
    <?php foreach ((array) $extraCss as $css): ?>
      <link rel="stylesheet" href="<?= Security::esc($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
</head>
<body<?= Auth::perfil() === 'professor' || Operacional::ehMonitor() ? ' class="com-barra"' : '' ?>>

<div class="app-layout">

  <!-- Sidebar -->
  <?php require_once __DIR__ . '/../components/sidebar.php'; ?>

  <!-- Main area -->
  <div class="main-content" id="mainContent">

    <!-- Top bar -->
    <?php require_once __DIR__ . '/../components/topbar.php'; ?>

    <!-- Flash messages -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
      <div class="flash-wrap">
        <div class="alert alert-success" role="alert" data-autohide="5000">
          <?= Icone::svg('check-circle') ?>
          <span><?= Security::esc($_SESSION['flash_success']) ?></span>
        </div>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <div class="flash-wrap">
        <div class="alert alert-error" role="alert" data-autohide="7000">
          <?= Icone::svg('warning-circle') ?>
          <span><?= Security::esc($_SESSION['flash_error']) ?></span>
        </div>
      </div>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- Page content -->
    <main class="page-content">
      <?= $content ?? '' ?>
    </main>

    <?php require __DIR__ . '/../components/barra_inferior.php'; ?>

  </div><!-- /.main-content -->

</div><!-- /.app-layout -->

<!-- Overlay for mobile sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script src="<?= Security::esc(APP_URL) ?>/public/assets/js/main.js?v=<?= $assetVersion ?>"></script>
<?php if (!empty($extraJs)): ?>
  <?php foreach ((array) $extraJs as $js): ?>
    <script src="<?= Security::esc($js) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
