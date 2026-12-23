<?php
$pageTitle  = 'Projetos';
$activePage = 'projetos';

$projetos    = $data['projetos']    ?? [];
$q           = $data['q']           ?? '';
$institutoId = $data['institutoId'] ?? 0;
$institutos  = $data['institutos']  ?? [];
$page        = $data['page']        ?? 1;
$total       = $data['total']       ?? 0;
$totalPages  = $data['totalPages']  ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Projetos</h1>
    <p class="page-desc"><?= $total ?> projeto<?= $total !== 1 ? 's' : '' ?> cadastrado<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <div class="page-actions">
    <?php $importar = 'projetos'; require ROOT_PATH . '/app/views/components/importar.php'; ?>
  <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/novo" class="btn btn-primary">
    <?= Icone::svg('plus') ?>
    Novo projeto
  </a>
  </div>
</div>

<!-- Search -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input
        type="search"
        name="q"
        value="<?= Security::esc($q) ?>"
        placeholder="Buscar por nome…"
        class="form-control"
        style="max-width:320px"
      >
      <select name="instituto_id" class="form-control" style="max-width:220px">
        <option value="">Todos os institutos</option>
        <?php foreach ($institutos as $inst): ?>
          <option value="<?= $inst['id'] ?>" <?= $institutoId == $inst['id'] ? 'selected' : '' ?>><?= Security::esc($inst['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline">Buscar</button>
      <?php if ($q || $institutoId): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <?php if (empty($projetos)): ?>
    <div class="empty-state">
      <?= Icone::svg('folder') ?>
      <p>Nenhum projeto encontrado.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Projeto</th>
            <th>Núcleos</th>
            <th>Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($projetos as $p): ?>
          <tr>
            <td data-label="Projeto" data-primary>
              <div class="flex items-center gap-3">
                <?php if ($p['logo']): ?>
                  <img class="foto-quadrada"
                    src="<?= Security::esc(APP_URL . '/uploads/' . $p['logo']) ?>"
                    alt=""
                    width="36" height="36"
                   
                    loading="lazy">
                <?php else: ?>
                  <div class="icone-caixa">
                    <?= Icone::svg('folder') ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div class="forte"><?= Security::esc($p['nome']) ?></div>
                  <div class="text-sm text-muted leve"><?= Security::esc($p['instituto_nome']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Núcleos"><?= $p['total_nucleos'] ?></td>
            <td data-label="Status">
              <span class="badge <?= $p['status'] === 'ativo' ? 'badge-verde' : 'badge-cinza' ?>">
                <?= $p['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?>
              </span>
            </td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $p['id'] ?>/termos" class="btn btn-outline btn-sm">
                  <?= Icone::svg('file-text') ?>
                  Termos e metas
                </a>
                <?php if (in_array((int) $p['id'], Escopo::projetosInteiros((int) Auth::id()), true)): ?>
                <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $p['id'] ?>/modelos" class="btn btn-outline btn-sm">
                  <?= Icone::svg('clipboard-text') ?>
                  Relatórios
                </a>
                <?php endif; ?>
                <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $p['id'] ?>/requisitos" class="btn btn-outline btn-sm">
                  <?= Icone::svg('list-checks') ?>
                  Checklist
                </a>
                <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $p['id'] ?>/editar" class="btn btn-outline btn-sm">
                  <?= Icone::svg('pencil-simple') ?>
                  Editar
                </a>
                <?php if ($p['status'] === 'ativo'): ?>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $p['id'] ?>/inativar">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm btn-remover"
                    data-confirm="Inativar o projeto '<?= Security::esc($p['nome']) ?>'? Os núcleos vinculados não serão excluídos.">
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

    <!-- Pagination -->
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
