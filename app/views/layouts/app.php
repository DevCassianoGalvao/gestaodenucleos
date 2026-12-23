<?php $assetVersion = (string) max(filemtime(ROOT_PATH . '/public/assets/css/main.css'), filemtime(ROOT_PATH . '/public/assets/js/main.js')); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= Security::esc($pageTitle ?? 'Painel') ?> — <?= Security::esc(APP_NAME) ?></title>
  <link rel="icon" href="<?= Security::esc(APP_URL) ?>/public/assets/favicon.svg" type="image/svg+xml">
  <link rel="preload" href="<?= Security::esc(APP_URL) ?>/public/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Security::esc(APP_URL) ?>/public/assets/css/main.css?v=<?= $assetVersion ?>">
  <?php if (!empty($extraCss)): ?>
    <?php foreach ((array) $extraCss as $css): ?>
      <link rel="stylesheet" href="<?= Security::esc($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <script>try { if (localStorage.getItem('menu_mini') === '1') document.documentElement.classList.add('menu-mini'); } catch (_) {}</script>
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
        <div class="alert alert-success" role="alert" data-autohide="8000">
          <?= Icone::svg('check-circle') ?>
          <span><?= Security::esc($_SESSION['flash_success']) ?></span>
          <button type="button" class="alert-fechar" aria-label="Fechar aviso"><?= Icone::svg('x') ?></button>
        </div>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <div class="flash-wrap">
        <div class="alert alert-error" role="alert">
          <?= Icone::svg('warning-circle') ?>
          <span><?= Security::esc($_SESSION['flash_error']) ?></span>
          <button type="button" class="alert-fechar" aria-label="Fechar aviso"><?= Icone::svg('x') ?></button>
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

<!-- Ajuda da tela atual e janela de confirmação -->
<dialog class="gaveta" id="gavetaAjuda" aria-labelledby="gavetaTitulo">
  <div class="gaveta-topo"><h2 id="gavetaTitulo">Ajuda desta tela</h2><button type="button" class="btn btn-icone" data-fechar aria-label="Fechar ajuda"><?= Icone::svg('x') ?></button></div>
  <div class="gaveta-corpo"></div>
</dialog>
<dialog class="janela" id="janela" aria-labelledby="janelaTexto">
  <p id="janelaTexto"></p>
  <div class="janela-acoes"><button type="button" class="btn btn-outline" data-fechar>Voltar</button><button type="button" class="btn btn-primary" data-ok></button></div>
</dialog>

<!-- Overlay for mobile sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script src="<?= Security::esc(APP_URL) ?>/public/assets/js/main.js?v=<?= $assetVersion ?>"></script>
<?php if (Operacional::pode()): ?>
  <script src="<?= Security::esc(APP_URL) ?>/public/assets/js/offline.js?v=<?= filemtime(ROOT_PATH . '/public/assets/js/offline.js') ?>" data-base="<?= Security::esc(APP_URL) ?>" data-uid="<?= (int) Auth::id() ?>"></script>
<?php endif; ?>
<?php if (!empty($extraJs)): ?>
  <?php foreach ((array) $extraJs as $js): ?>
    <script src="<?= Security::esc($js) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
