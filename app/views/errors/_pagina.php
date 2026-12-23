<?php
// Página de erro. Precisa funcionar mesmo quando o resto do sistema não carregou.
$_base = defined('APP_URL') ? htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') : '';
$_css  = __DIR__ . '/../../../public/assets/css/main.css';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $titulo ?></title>
  <link rel="stylesheet" href="<?= $_base ?>/public/assets/css/main.css?v=<?= (int) @filemtime($_css) ?>">
</head>
<body>
  <div class="publica">
    <main class="erro-pagina">
      <div class="codigo">Erro <?= $codigo ?></div>
      <h1><?= $titulo ?></h1>
      <p><?= $texto ?></p>
      <a class="btn btn-primary" href="<?= $_base ?: '/' ?>">Voltar ao início</a>
    </main>
  </div>
</body>
</html>
