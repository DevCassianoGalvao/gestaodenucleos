<?php $assetVersion = (string) filemtime(ROOT_PATH . '/public/assets/css/main.css'); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Entrar — <?= Security::esc(APP_NAME) ?></title>
  <link rel="preload" href="<?= Security::esc(APP_URL) ?>/public/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Security::esc(APP_URL) ?>/public/assets/css/main.css?v=<?= $assetVersion ?>">
</head>
<body>

<div class="entrada">
  <div class="entrada-form">
    <div class="entrada-marca"><?php require ROOT_PATH . '/app/views/components/simbolo.php'; ?><?= Security::esc(APP_NAME) ?></div>

    <main>
      <h1>Entrar</h1>
      <p class="text-muted mb-6">Use o e-mail e a senha do seu cadastro.</p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error mb-4" role="alert"><?= Icone::svg('warning-circle') ?><span><?= Security::esc($error) ?></span></div>
      <?php endif; ?>
      <?php if (!empty($success)): ?>
        <div class="alert alert-success mb-4" role="alert"><?= Icone::svg('check-circle') ?><span><?= Security::esc($success) ?></span></div>
      <?php endif; ?>

      <form method="POST" action="<?= Security::esc(APP_URL) ?>/login" novalidate>
        <?= Security::csrfField() ?>
        <div class="form-group">
          <label class="form-label" for="email">E-mail</label>
          <input type="email" id="email" name="email" class="form-control" value="<?= Security::esc($_POST['email'] ?? '') ?>" autocomplete="email" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" for="senha">Senha</label>
          <div class="campo-senha">
            <input type="password" id="senha" name="senha" class="form-control" autocomplete="current-password" required>
            <button type="button" id="toggleSenha" aria-label="Mostrar senha" aria-pressed="false"><span><?= Icone::svg('eye') ?></span><span hidden><?= Icone::svg('eye-slash') ?></span></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg mt-2">Entrar</button>
      </form>
    </main>

    <p class="text-sm text-muted">Acesso restrito a pessoas autorizadas.</p>
  </div>

  <!-- Linhas de quadra -->
  <div class="entrada-quadra" aria-hidden="true">
    <svg viewBox="0 0 800 900" preserveAspectRatio="xMidYMid slice" fill="none" stroke="#6E9BD8" stroke-opacity=".55" stroke-width="5">
      <g transform="rotate(-18 400 450)">
        <rect x="120" y="-160" width="560" height="1220"/>
        <path d="M120 450h560M270 -160v190h260v-190M270 1060V870h260v190M170 -160v60a230 230 0 0 0 460 0v-60M170 1060v-60a230 230 0 0 1 460 0v60"/>
        <path d="M330 30a70 70 0 0 0 140 0M330 870a70 70 0 0 1 140 0"/>
        <circle cx="400" cy="450" r="92"/>
        <circle cx="400" cy="450" r="26" fill="#E07B2A" stroke="none"/>
      </g>
    </svg>
  </div>
</div>

<script>
document.getElementById('toggleSenha').addEventListener('click', function () {
  var campo = document.getElementById('senha'), mostra = campo.type === 'password';
  campo.type = mostra ? 'text' : 'password';
  this.setAttribute('aria-pressed', mostra);
  this.setAttribute('aria-label', mostra ? 'Ocultar senha' : 'Mostrar senha');
  this.children[0].hidden = mostra; this.children[1].hidden = !mostra;
});
</script>

</body>
</html>
