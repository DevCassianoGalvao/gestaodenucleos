<?php
$pageTitle  = 'Fotos das aulas';
$activePage = 'evidencias';

$evidencias = $data['evidencias'] ?? [];
$nucleos    = $data['nucleos']    ?? [];
$nucleoId   = $data['nucleoId']   ?? 0;
$page       = $data['page']       ?? 1;
$total      = $data['total']      ?? 0;
$totalPages = $data['totalPages'] ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Fotos das aulas</h1>
    <p class="page-desc"><?= $total ?> foto<?= $total !== 1 ? 's' : '' ?> enviada<?= $total !== 1 ? 's' : '' ?> pelas atividades</p>
  </div>
</div>

<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <select name="nucleo_id" class="form-control" style="max-width:280px">
        <option value="">Todos os núcleos</option>
        <?php foreach ($nucleos as $n): ?>
          <option value="<?= $n['id'] ?>" <?= $nucleoId == $n['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($nucleoId): ?><a href="<?= Security::esc(APP_URL) ?>/admin/evidencias" class="btn btn-outline">Limpar</a><?php endif; ?>
    </form>
  </div>
</div>

<?php if (empty($evidencias)): ?>
  <div class="card"><div class="empty-state"><?= Icone::svg('image') ?><p>Nenhuma evidência enviada ainda.</p></div></div>
<?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($evidencias as $e): ?>
      <a href="<?= Security::esc(APP_URL . '/uploads/' . ($e['arquivo_original'] ?? $e['arquivo_path'])) ?>" target="_blank" rel="noopener" class="card foto-cartao">
        <img src="<?= Security::esc(APP_URL . '/uploads/' . $e['arquivo_path']) ?>" alt="">
        <div class="foto-legenda">
          <div class="forte"><?= Security::esc($e['nucleo_nome']) ?></div>
          <div class="text-xs text-muted"><?= Security::esc($e['projeto_nome']) ?> · <?= Security::esc($e['professor_nome']) ?></div>
          <div class="text-xs text-muted mt-1">
            Aula de <?= date('d/m/Y', strtotime($e['data_atividade'])) ?>
            <?php if ($e['registrado_retroativamente']): ?><span class="badge badge-amarelo">Retroativo</span><?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($totalPages > 1): ?>
  <div class="pagination">
    <span class="text-sm text-muted">Página <?= $page ?> de <?= $totalPages ?></span>
    <div class="acoes">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>&nucleo_id=<?= $nucleoId ?>" class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
