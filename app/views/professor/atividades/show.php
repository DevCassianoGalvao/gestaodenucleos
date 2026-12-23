<?php
$pageTitle  = 'Atividade';
$activePage = 'atividades';

$atividade  = $data['atividade']  ?? [];
$evidencias = $data['evidencias'] ?? [];

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/professor/atividades" class="voltar"><?= Icone::svg('arrow-left') ?> Atividades</a>
    <h1 class="page-title">Atividade de <?= date('d/m/Y', strtotime($atividade['data'])) ?></h1>
    <p class="page-desc"><?= Security::esc($atividade['professor_nome']) ?><?= $atividade['registrado_por_nome'] ? ', registrada por ' . Security::esc($atividade['registrado_por_nome']) : '' ?></p>
    <?php if ($atividade['registrado_retroativamente']): ?>
      <p class="page-desc"><span class="badge badge-amarelo">Lançamento retroativo</span></p>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-6">
  <div class="card-body">
    <p class="pre"><?= Security::esc($atividade['descricao']) ?></p>
    <?php if ($atividade['observacoes']): ?>
      <hr class="divider">
      <div class="text-sm text-muted"><strong>Observações:</strong> <?= Security::esc($atividade['observacoes']) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($evidencias): ?>
<div class="card">
  <div class="card-header"><h2 class="card-title">Fotos <span class="text-xs text-muted">(toque para abrir a original)</h2></span></div>
  <div class="card-body flex flex-wrap gap-3">
    <?php foreach ($evidencias as $e): ?>
      <a href="<?= Security::esc(APP_URL . '/uploads/' . ($e['arquivo_original'] ?? $e['arquivo_path'])) ?>" target="_blank" rel="noopener">
        <img class="foto-atividade" src="<?= Security::esc(APP_URL . '/uploads/' . $e['arquivo_path']) ?>" alt="">
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
