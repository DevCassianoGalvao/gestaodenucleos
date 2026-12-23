<?php
$pageTitle  = 'Alterar senha';
$activePage = 'senha';
$errors     = $errors ?? [];
$campos = [
    'senha_atual'   => ['Senha atual', 'current-password'],
    'senha'         => ['Nova senha (mínimo 8 caracteres)', 'new-password'],
    'senha_confirm' => ['Repita a nova senha', 'new-password'],
];
ob_start();
?>
<div class="page-header"><h1 class="page-title">Alterar senha</h1></div>

<?php if (!empty($obrigatoria)): ?>
<div class="alert alert-warning mb-4" role="alert">
  <span>Sua senha é uma senha padrão do sistema, conhecida por outras pessoas. Crie uma nova para continuar.</span>
</div>
<?php endif; ?>

<div class="card" style="max-width:440px">
  <div class="card-body">
    <form method="POST" action="<?= Security::esc(APP_URL) ?>/senha" novalidate>
      <?= Security::csrfField() ?>
      <?php foreach ($campos as $nome => [$rotulo, $auto]): ?>
      <div class="form-group">
        <label class="form-label" for="<?= $nome ?>"><?= $rotulo ?></label>
        <input type="password" id="<?= $nome ?>" name="<?= $nome ?>" autocomplete="<?= $auto ?>" required
               class="form-control <?= isset($errors[$nome]) ? 'is-invalid' : '' ?>">
        <?php if (isset($errors[$nome])): ?><div class="form-error"><?= Security::esc($errors[$nome]) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-primary btn-full">Salvar nova senha</button>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
