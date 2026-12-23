<?php
$pageTitle = 'Link Inválido';
ob_start();
?>

<div class="public-header">
  <div class="public-header-logo">
    <?= Icone::svg('warning-circle') ?>
  </div>
  <h1><?= Security::esc(APP_NAME) ?></h1>
  <p>Plataforma de Gestão de Núcleos</p>
</div>

<div class="public-body ta-c">
  <div class="mb-6">
    <div class="icone-aviso">
      <?= Icone::svg('x-circle') ?>
    </div>
    <h2 class="mb-2">Link inválido ou expirado</h2>
    <p class="text-muted">
      <?= Security::esc($motivo ?? 'Este link de convite não é mais válido.') ?>
    </p>
  </div>

  <div class="alert alert-info ta-l">
    <?= Icone::svg('info') ?>
    <span>Solicite um novo link de convite ao seu professor ou coordenador.</span>
  </div>
</div>

<div class="public-footer">
  <?= Security::esc(APP_NAME) ?> &copy; <?= date('Y') ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/public.php';
?>
