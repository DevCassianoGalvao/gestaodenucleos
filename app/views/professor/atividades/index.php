<?php
$pageTitle  = 'Atividades';
$activePage = 'atividades';

$atividades = $data['atividades'] ?? [];
$page       = $data['page']       ?? 1;
$total      = $data['total']      ?? 0;
$totalPages = $data['totalPages'] ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Atividades</h1>
    <p class="page-desc"><?= $total ?> atividade<?= $total !== 1 ? 's' : '' ?> registrada<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <a href="<?= Security::esc(APP_URL) ?>/professor/atividades/nova" class="btn btn-primary">
    <?= Icone::svg('plus') ?>
    Registrar atividade
  </a>
</div>

<?php require ROOT_PATH . '/app/views/components/seletor_nucleo.php'; ?>

<?php if (empty($atividades)): ?>
  <div class="card">
    <div class="empty-state">
      <?= Icone::svg('notebook') ?>
      <p>Nenhuma atividade registrada ainda.</p>
    </div>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table class="responsive-table">
        <thead><tr><th>Data</th><th>Descrição</th><th class="ta-c">Evidências</th><th class="ta-r">Ações</th></tr></thead>
        <tbody>
          <?php foreach ($atividades as $a): ?>
          <tr>
            <td data-label="Data" data-primary>
              <?= date('d/m/Y', strtotime($a['data'])) ?>
              <?php if ($a['registrado_retroativamente']): ?><span class="badge badge-amarelo">Retroativo</span><?php endif; ?>
              <?php if (Operacional::ehMonitor()): ?><div class="text-xs text-muted"><?= Security::esc($a['professor_nome']) ?></div><?php endif; ?>
            </td>
            <td data-label="Descrição"><div class="corta"><?= Security::esc($a['descricao']) ?></div></td>
            <td class="ta-c" data-label="Evidências"><?= (int) $a['total_evidencias'] ?></td>
            <td class="ta-r" data-label="Ações" data-actions>
              <a href="<?= Security::esc(APP_URL) ?>/professor/atividades/<?= $a['id'] ?>" class="btn btn-outline btn-sm">Ver</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <span class="text-sm text-muted">Página <?= $page ?> de <?= $totalPages ?></span>
      <div class="acoes">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
