<?php
$pageTitle  = 'Institutos';
$activePage = 'institutos';

$institutos = $data['institutos'] ?? [];
$q          = $data['q']          ?? '';
$page       = $data['page']       ?? 1;
$total      = $data['total']      ?? 0;
$totalPages = $data['totalPages'] ?? 1;

$podeEditar   = Permissao::has(Auth::id(), 'institutos.editar');
$podeExcluir  = Permissao::has(Auth::id(), 'institutos.excluir');

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Institutos</h1>
    <p class="page-desc"><?= $total ?> instituto<?= $total !== 1 ? 's' : '' ?> cadastrado<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <?php if ($podeEditar): ?>
  <div class="page-actions">
    <?php $importar = 'institutos'; require ROOT_PATH . '/app/views/components/importar.php'; ?>
  <a href="<?= Security::esc(APP_URL) ?>/admin/institutos/novo" class="btn btn-primary">
    <?= Icone::svg('plus') ?>
    Novo instituto
  </a>
  </div>
  <?php endif; ?>
</div>

<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input type="search" name="q" value="<?= Security::esc($q) ?>" placeholder="Buscar por nome…"
             class="form-control" style="max-width:320px">
      <button type="submit" class="btn btn-outline">Buscar</button>
      <?php if ($q): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/institutos" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <?php if (empty($institutos)): ?>
    <div class="empty-state">
      <?= Icone::svg('buildings') ?>
      <p>Nenhum instituto encontrado.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Instituto</th>
            <th>Responsável</th>
            <th>Projetos ativos</th>
            <th>Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($institutos as $i): ?>
          <tr>
            <td data-label="Instituto" data-primary>
              <div class="flex items-center gap-3">
                <?php if ($i['logotipo']): ?>
                  <img class="foto-quadrada" src="<?= Security::esc(APP_URL . '/uploads/' . $i['logotipo']) ?>" alt="" width="36" height="36"
                       loading="lazy">
                <?php else: ?>
                  <div class="icone-caixa">
                    <?= Icone::svg('buildings') ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div class="forte"><?= Security::esc($i['nome']) ?></div>
                  <?php if ($i['identificacao']): ?>
                    <div class="text-xs text-muted"><?= Security::esc($i['identificacao']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td data-label="Responsável"><?= Security::esc($i['responsavel_nome'] ?: '—') ?></td>
            <td data-label="Projetos ativos"><?= $i['total_projetos'] ?></td>
            <td data-label="Status">
              <span class="badge <?= $i['status'] === 'ativo' ? 'badge-verde' : 'badge-cinza' ?>">
                <?= $i['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?>
              </span>
            </td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <a href="<?= Security::esc(APP_URL) ?>/admin/projetos?instituto_id=<?= $i['id'] ?>" class="btn btn-outline btn-sm">
                  <?= Icone::svg('folder') ?>
                  Projetos
                </a>
                <?php if ($podeEditar): ?>
                <a href="<?= Security::esc(APP_URL) ?>/admin/institutos/<?= $i['id'] ?>/editar" class="btn btn-outline btn-sm">
                  <?= Icone::svg('pencil-simple') ?>
                  Editar
                </a>
                <?php endif; ?>
                <?php if ($podeExcluir && $i['status'] === 'ativo'): ?>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/institutos/<?= $i['id'] ?>/inativar">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm btn-remover"
                    data-confirm="Inativar o instituto '<?= Security::esc($i['nome']) ?>'? Os projetos vinculados não serão excluídos.">
                    <?= Icone::svg('eye-slash') ?>
                    Inativar
                  </button>
                </form>
                <?php endif; ?>
              </div>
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
          <a href="?page=<?= $i ?><?= $q ? '&q=' . urlencode($q) : '' ?>"
             class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
