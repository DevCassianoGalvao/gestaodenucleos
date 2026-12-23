<?php
$pageTitle  = 'Chamada';
$activePage = 'frequencia';

$chamada   = $data['chamada']   ?? [];
$presencas = $data['presencas'] ?? [];

$totalAlunos   = count($presencas);
$totalPresentes = count(array_filter($presencas, fn($p) => $p['presente']));
$pct = $totalAlunos > 0 ? round(($totalPresentes / $totalAlunos) * 100) : 0;

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia" class="voltar"><?= Icone::svg('arrow-left') ?> Chamadas</a>
    <h1 class="page-title">Chamada — <?= date('d/m/Y', strtotime($chamada['data_aula'])) ?></h1>
    <p class="page-desc"><?= $totalPresentes ?>/<?= $totalAlunos ?> presentes (<?= $pct ?>%) · <?= Security::esc($chamada['professor_nome']) ?><?= $chamada['registrado_por_nome'] ? ', lançada por ' . Security::esc($chamada['registrado_por_nome']) : '' ?></p>
  </div>
</div>

<?php if ($chamada['sem_internet_em']): ?>
<div class="alert alert-info mb-4"><?= Icone::svg('wifi-slash') ?><span>Feita sem internet em <?= date('d/m/Y \à\s H:i', strtotime($chamada['sem_internet_em'])) ?> e enviada em <?= date('d/m/Y \à\s H:i', strtotime($chamada['criado_em'])) ?>.</span></div>
<?php endif; ?>

<!-- Summary bar -->
<div class="card mb-6 narrow-card-sm">
  <div class="card-body">
    <div class="flex justify-between mb-2">
      <span class="text-sm text-muted">Presença geral</span>
      <span class="forte text-lg"><?= $pct ?>%</span>
    </div>
    <div class="health-bar">
      <div class="health-bar-fill <?= $pct >= 75 ? 'verde' : ($pct >= 50 ? 'amarelo' : 'vermelho') ?>"
           style="width:<?= $pct ?>%"></div>
    </div>
    <div class="flex justify-between mt-2">
      <span class="text-xs text-muted"><?= $totalPresentes ?> presente<?= $totalPresentes !== 1 ? 's' : '' ?></span>
      <span class="text-xs text-muted"><?= $totalAlunos - $totalPresentes ?> ausente<?= ($totalAlunos - $totalPresentes) !== 1 ? 's' : '' ?></span>
    </div>
  </div>
</div>

<!-- Student list -->
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Lista de presença</h2>
  </div>
  <?php if (empty($presencas)): ?>
    <div class="empty-state"><p>Nenhum aluno registrado nesta chamada.</p></div>
  <?php else: ?>
    <div>
      <?php foreach ($presencas as $p): ?>
      <div class="presence-row <?= !$p['presente'] ? 'is-absent' : '' ?>">
        <?php if ($p['foto']): ?>
          <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $p['foto']) ?>"
               alt="" width="40" height="40"
               loading="lazy">
        <?php else: ?>
          <div class="avatar avatar-md">
            <?= Security::esc(mb_substr($p['nome'], 0, 1)) ?>
          </div>
        <?php endif; ?>
        <div class="presence-name"><?= Security::esc($p['nome']) ?></div>
        <?php if ($p['presente']): ?>
          <span class="presence-status is-present">
            <?= Icone::svg('check-circle') ?>
            Presente
          </span>
        <?php else: ?>
          <span class="presence-status is-absent">
            <?= Icone::svg('x-circle') ?>
            Ausente
          </span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
