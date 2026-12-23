<?php
$pageTitle  = 'Início';
$activePage = 'dashboard';

$aluno       = $data['aluno']        ?? null;
$presencas   = $data['presencas']    ?? [];
$proximasAulas = $data['proximasAulas'] ?? [];

$diasSemana = ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'];
$diasCurto  = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

$totalPresente = count(array_filter($presencas, fn($p) => $p['presente']));
$totalAulas    = count($presencas);
$pct           = $totalAulas > 0 ? round($totalPresente / $totalAulas * 100) : null;

ob_start();
?>

<div class="vitrine">
<div class="page-header">
  <h1 class="page-title">Olá, <?= Security::esc(explode(' ', Auth::user()['nome'])[0]) ?></h1>
  <p class="page-desc">
    <?php if ($aluno): ?>
      <?= Security::esc($aluno['nucleo']) ?> · <?= Security::esc($aluno['projeto']) ?>
    <?php else: ?>
      Nenhum núcleo encontrado.
    <?php endif; ?>
  </p>
</div>

<?php if (!$aluno): ?>
</div>
  <div class="alert alert-warning">
    <?= Icone::svg('warning') ?>
    <span>Seu cadastro ainda não foi associado a um núcleo. Entre em contato com seu professor.</span>
  </div>
<?php else: ?>

<!-- Cards de resumo -->
<div class="grid grid-3">

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('chart-line') ?>Minha frequência</div>
    <div class="stat-value">
      <?= $pct !== null ? $pct . '%' : '—' ?>
    </div>
    <div class="text-sm text-muted">Você foi a <?= $totalPresente ?> de <?= $totalAulas ?> aulas</div>
  </div>

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('calendar-check') ?>Última aula</div>
    <div class="stat-value">
      <?= !empty($presencas) ? date('d/m', strtotime($presencas[0]['data_aula'])) : '—' ?>
    </div>
    <?php if (!empty($presencas)): ?>
      <span class="badge <?= $presencas[0]['presente'] ? 'badge-verde' : 'badge-vermelho' ?>">
        <?= $presencas[0]['presente'] ? 'Presente' : 'Ausente' ?>
      </span>
    <?php endif; ?>
  </div>

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('calendar-dots') ?>Aulas por semana</div>
    <div class="stat-value"><?= count($proximasAulas) ?></div>
    <div class="text-sm text-muted"><?= count($proximasAulas) === 1 ? 'dia por semana' : 'dias e horários' ?></div>
  </div>

</div>

</div>

<?php require ROOT_PATH . '/app/views/components/avisos.php'; ?>
<?php if ($aluno['status'] === 'espera'): ?>
<div class="alert alert-warning mb-4"><?= Icone::svg('hourglass') ?><span><b>Você está na lista de espera.</b> Quando abrir vaga, o professor avisa.</span></div>
<?php endif; ?>
<?php if ($_falta = Aluno::falta($aluno)): ?>
<div class="alert alert-warning mb-4"><?= Icone::svg('warning') ?><span>Sua ficha está incompleta. Falta: <?= Security::esc(implode(', ', $_falta)) ?>. <a class="forte" href="<?= Security::esc(APP_URL) ?>/aluno/ficha">Completar ficha</a></span></div>
<?php endif; ?>

<!-- Grade de horários -->
<?php if (!empty($proximasAulas)): ?>
<div class="card mb-6">
  <div class="card-header">
    <h2 class="card-title">Horários do núcleo</h2>
  </div>
  <div class="card-body flex flex-wrap gap-2">
    <?php foreach ($proximasAulas as $h): ?>
      <div class="horario">
        <span class="forte"><?= $diasCurto[(int)$h['dia_semana']] ?></span>
        <span class="text-muted"><?= substr($h['horario_inicio'],0,5) ?>–<?= substr($h['horario_fim'],0,5) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Histórico de presenças -->
<?php if (!empty($presencas)): ?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Últimas presenças</h2>
  </div>
  <div class="card-body corpo-lista">
    <?php foreach ($presencas as $p): ?>
    <div class="linha-item">
      <span><?= ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'][(int) date('w', strtotime($p['data_aula']))] . ', ' . date('d/m/Y', strtotime($p['data_aula'])) ?></span>
      <span class="badge <?= $p['presente'] ? 'badge-verde' : 'badge-vermelho' ?>">
        <?= $p['presente'] ? 'Presente' : 'Ausente' ?>
      </span>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
