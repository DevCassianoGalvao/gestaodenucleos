<?php
$pageTitle  = 'Minha ficha';
$activePage = 'ficha';
$v = fn(string $c) => Security::esc((string) ($oldData[$c] ?? $aluno[$c] ?? ''));
$_exige = true;
ob_start();
?>
<div class="page-header"><h1 class="page-title">Minha ficha</h1><p class="page-desc">Para o professor saber quem chamar e como cuidar de você</p></div>
<?php if ($errors): ?><div class="alert alert-error mb-4" role="alert"><?= Icone::svg('warning-circle') ?><span>Confira os campos em vermelho.</span></div><?php endif; ?>
<form method="POST" action="<?= Security::esc(APP_URL) ?>/aluno/ficha" novalidate><?= Security::csrfField() ?>
  <?php if (!$aluno['data_nascimento']): ?>
  <div class="card mb-4"><div class="card-body"><div class="form-group"><label class="form-label" for="data_nascimento">Data de nascimento <span class="req">*</span></label>
    <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= $v('data_nascimento') ?>">
    <?php if (!empty($errors['data_nascimento'])): ?><div class="form-error"><?= Security::esc($errors['data_nascimento']) ?></div><?php endif; ?></div></div></div>
  <?php endif; ?>
  <?php require ROOT_PATH . '/app/views/components/ficha_campos.php'; ?>
  <button class="btn btn-primary">Salvar ficha</button>
</form>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
