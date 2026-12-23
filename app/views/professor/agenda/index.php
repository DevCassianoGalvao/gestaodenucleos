<?php
$pageTitle  = 'Minha agenda';
$activePage = 'agenda';

$hojeAulas     = $data['hojeAulas']     ?? [];
$semana        = $data['semana']        ?? [];
$dias          = $data['dias']          ?? [];
$diaSemanaHoje = $data['diaSemanaHoje'] ?? 0;

$statusLabel = [
    'prevista'               => ['Prevista',              'badge-azul'],
    'realizada'              => ['Realizada',              'badge-verde'],
    'justificativa_pendente' => ['Justificativa pendente', 'badge-vermelho'],
    'justificada'            => ['Justificada',             'badge-amarelo'],
    'cancelada'               => ['Cancelada',               'badge-cinza'],
];

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Minha agenda</h1>
    <p class="page-desc">Seus horários de aula e turmas</p>
  </div>
</div>

<!-- Hoje -->
<div class="card mb-6">
  <div class="card-header">
    <h2 class="card-title">Hoje — <?= Security::esc($dias[$diaSemanaHoje]) ?>, <?= date('d/m/Y') ?></h2>
  </div>
  <div class="card-body">
    <?php if (empty($hojeAulas)): ?>
      <div class="vazio">
        <?= Icone::svg('calendar-x') ?>
        Nenhuma aula prevista para hoje.
      </div>
    <?php else: ?>
      <?php foreach ($hojeAulas as $a): [$label, $badge] = $statusLabel[$a['status']] ?? [$a['status'], 'badge-cinza']; ?>
        <div class="linha-item">
          <div>
            <div class="forte"><?= substr($a['horario_inicio'], 0, 5) ?> — <?= substr($a['horario_fim'], 0, 5) ?></div>
            <div class="text-sm text-muted"><?= Security::esc($a['nucleo_nome']) ?></div>
          </div>
          <span class="badge <?= $badge ?>"><?= $label ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Semana -->
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Horários da semana</h2>
  </div>
  <div class="card-body">
    <?php if (empty($semana)): ?>
      <div class="vazio">
        <?= Icone::svg('calendar-blank') ?>
        Nenhum horário cadastrado. Fale com a administração para configurar sua grade.
      </div>
    <?php else: ?>
      <?php foreach ($dias as $idx => $nome): if (empty($semana[$idx])) continue; ?>
        <div class="mb-4">
          <div class="rotulo">
            <?= Security::esc($nome) ?><?= $idx === $diaSemanaHoje ? ' <span class="badge badge-azul">Hoje</span>' : '' ?>
          </div>
          <?php foreach ($semana[$idx] as $s): ?>
            <div class="horario-linha">
              <?= Icone::svg('clock') ?>
              <span><?= substr($s['horario_inicio'], 0, 5) ?> às <?= substr($s['horario_fim'], 0, 5) ?></span>
              <span class="text-sm text-muted"><?= Security::esc($s['nucleo_nome']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
