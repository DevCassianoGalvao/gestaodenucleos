<?php $assetVersion = (string) filemtime(ROOT_PATH . '/public/assets/css/main.css'); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Entrar — <?= Security::esc(APP_NAME) ?></title>
  <link rel="icon" href="<?= Security::esc(APP_URL) ?>/public/assets/favicon.svg" type="image/svg+xml">
  <link rel="preload" href="<?= Security::esc(APP_URL) ?>/public/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Security::esc(APP_URL) ?>/public/assets/css/main.css?v=<?= $assetVersion ?>">
</head>
<body>

<div class="entrada">
  <div class="entrada-form">
    <div class="entrada-marca"><?php require ROOT_PATH . '/app/views/components/simbolo.php'; ?><?= Security::esc(APP_NAME) ?></div>

    <main>
      <h1>Entrar</h1>
      <p class="entrada-sub">Use o e-mail e a senha do seu cadastro.</p>

      <?php if (!empty($success)): ?>
        <div class="alert alert-success mb-4" role="alert"><?= Icone::svg('check-circle') ?><span><?= Security::esc($success) ?></span></div>
      <?php endif; ?>

      <form method="POST" action="<?= Security::esc(APP_URL) ?>/login" novalidate>
        <?= Security::csrfField() ?>
        <div class="form-group">
          <label class="form-label" for="email">E-mail</label>
          <input type="email" id="email" name="email" class="form-control" value="<?= Security::esc($email) ?>" autocomplete="email" required<?= $email === '' ? ' autofocus' : '' ?>>
        </div>
        <div class="form-group">
          <label class="form-label" for="senha">Senha</label>
          <div class="campo-senha">
            <input type="password" id="senha" name="senha" class="form-control" autocomplete="current-password" required<?= $email !== '' ? ' autofocus' : '' ?><?= !empty($error) ? ' aria-describedby="erroEntrar"' : '' ?>>
            <button type="button" id="toggleSenha" aria-label="Mostrar senha" aria-pressed="false"><span><?= Icone::svg('eye') ?></span><span hidden><?= Icone::svg('eye-slash') ?></span></button>
          </div>
        </div>
        <?php if (!empty($error)): ?>
        <p class="entrada-erro" id="erroEntrar" role="alert"><?= Icone::svg('warning-circle') ?><span><?= Security::esc($error) ?></span></p>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Entrar</button>
        <p class="entrada-esqueceu text-sm text-muted">Esqueceu a senha? Peça uma nova à coordenação do seu projeto.</p>
      </form>
    </main>

    <p class="entrada-pe text-sm text-muted">Acesso restrito a pessoas autorizadas.</p>
  </div>

  <div class="entrada-arte">
    <div class="vidro entrada-dicas">
      <h2>Precisa de ajuda para entrar?</h2>
      <ul>
        <li><?= Icone::svg('key') ?><span><b>Esqueceu a senha?</b> Peça uma nova à coordenação do seu projeto.</span></li>
        <li><?= Icone::svg('link-simple') ?><span><b>Ainda não tem cadastro?</b> Use o link de convite que você recebeu.</span></li>
        <li><?= Icone::svg('question') ?><span><b>Já entrou e ficou com dúvida?</b> Toque em Ajuda, no alto de qualquer tela.</span></li>
      </ul>
    </div>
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
