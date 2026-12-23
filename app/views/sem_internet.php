<?php $_a = Security::esc(APP_URL) . '/public/assets'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sem internet — <?= Security::esc(APP_NAME) ?></title>
  <link rel="icon" href="<?= $_a ?>/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= $_a ?>/css/main.css">
</head>
<body class="tela-offline">
<main class="offline">
  <h1 class="page-title"><?= Icone::svg('wifi-slash') ?>Sem internet</h1>
  <p id="offTexto" class="page-desc">Verifique o sinal e tente de novo.</p>
  <div id="offVoltou" class="alert alert-success mb-4" hidden><?= Icone::svg('check-circle') ?><span>A internet voltou.</span></div>
  <p class="mb-6"><button type="button" class="btn btn-outline" id="offTentar">Tentar de novo</button></p>
  <div id="offFila"></div>
  <form id="offForm" hidden>
    <div class="card mb-4"><div class="card-body">
      <div class="form-group" id="offCampoNucleo"><label class="form-label" for="offNucleo">Núcleo</label><select id="offNucleo" class="form-control"></select></div>
      <div class="form-group"><label class="form-label" for="offAula">Aula</label><select id="offAula" class="form-control"></select></div>
    </div></div>
    <div class="card mb-6"><div class="card-header"><div><h2 class="card-title">Lista de presença</h2><p class="text-sm text-muted">Toque em quem faltou.</p></div></div>
      <div class="card-body p-0" id="offLista"></div></div>
    <div class="form-actions barra-salvar"><span class="barra-salvar-total" role="status" id="offTotal"></span><button class="btn btn-primary">Guardar no celular</button></div>
  </form>
</main>
<script src="<?= $_a ?>/js/offline.js" data-base="<?= Security::esc(APP_URL) ?>" data-pagina="1"></script>
</body>
</html>
