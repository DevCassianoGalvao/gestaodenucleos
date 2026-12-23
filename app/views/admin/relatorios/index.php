<?php
$pageTitle  = 'Consultas';
$activePage = 'relatorios';

ob_start();
?>

<div class="page-header">
  <h1 class="page-title">Consultas</h1>
  <p class="page-desc">Visualize e exporte os dados do sistema</p>
</div>

<div class="grid grid-3">
  <a href="<?= Security::esc(APP_URL) ?>/admin/relatorios/inscritos" class="card atalho">
    <?= Icone::svg('users') ?>
    <div class="atalho-nome">Inscritos</div>
    <div class="text-sm text-muted mt-1">Alunos por instituto, projeto e núcleo</div>
  </a>

  <a href="<?= Security::esc(APP_URL) ?>/admin/relatorios/frequencia" class="card atalho">
    <?= Icone::svg('list-checks') ?>
    <div class="atalho-nome">Frequência</div>
    <div class="text-sm text-muted mt-1">Presença por aluno, núcleo e período — exportável</div>
  </a>

  <a href="<?= Security::esc(APP_URL) ?>/admin/aulas" class="card atalho">
    <?= Icone::svg('calendar-check') ?>
    <div class="atalho-nome">Aulas</div>
    <div class="text-sm text-muted mt-1">Previstas, realizadas, justificadas e canceladas</div>
  </a>

  <a href="<?= Security::esc(APP_URL) ?>/admin/checkins" class="card atalho">
    <?= Icone::svg('map-pin') ?>
    <div class="atalho-nome">Check-ins</div>
    <div class="text-sm text-muted mt-1">Geolocalização dos professores</div>
  </a>

  <a href="<?= Security::esc(APP_URL) ?>/admin/monitor" class="card atalho">
    <?= Icone::svg('pulse') ?>
    <div class="atalho-nome">Monitoramento</div>
    <div class="text-sm text-muted mt-1">Atividade dos professores</div>
  </a>

  <a href="<?= Security::esc(APP_URL) ?>/admin/exportacao" class="card atalho">
    <?= Icone::svg('download-simple') ?>
    <div class="atalho-nome">Exportação de alunos</div>
    <div class="text-sm text-muted mt-1">Planilha .xlsx com filtros</div>
  </a>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
