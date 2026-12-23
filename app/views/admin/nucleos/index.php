<?php
$pageTitle  = 'Núcleos';
$activePage = 'nucleos';

$nucleos    = $data['nucleos']    ?? [];
$projetos   = $data['projetos']   ?? [];
$q          = $data['q']          ?? '';
$projetoId  = $data['projetoId']  ?? 0;
$page       = $data['page']       ?? 1;
$total      = $data['total']      ?? 0;
$totalPages = $data['totalPages'] ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Núcleos</h1>
    <p class="page-desc"><?= $total ?> núcleo<?= $total !== 1 ? 's' : '' ?> cadastrado<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <div class="page-actions">
    <?php $importar = 'nucleos'; require ROOT_PATH . '/app/views/components/importar.php'; ?>
  <a href="<?= Security::esc(APP_URL) ?>/admin/nucleos/novo" class="btn btn-primary">
    <?= Icone::svg('plus') ?>
    Novo núcleo
  </a>
  </div>
</div>

<!-- Filters -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input type="search" name="q" value="<?= Security::esc($q) ?>"
             placeholder="Buscar por nome ou município…"
             class="form-control" style="max-width:260px">
      <select name="projeto_id" class="form-control" style="max-width:200px">
        <option value="">Todos os projetos</option>
        <?php foreach ($projetos as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $projetoId == $p['id'] ? 'selected' : '' ?>>
            <?= Security::esc($p['nome']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($q || $projetoId): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/nucleos" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <?php if (empty($nucleos)): ?>
    <div class="empty-state">
      <?= Icone::svg('map-pin') ?>
      <p>Nenhum núcleo encontrado.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Núcleo</th>
            <th>Projeto</th>
            <th>Município / UF</th>
            <th>Alunos</th>
            <th>Professores</th>
            <th>Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($nucleos as $n): ?>
          <tr>
            <td class="forte" data-label="Núcleo" data-primary><?= Security::esc($n['nome']) ?></td>
            <td data-label="Projeto" class="text-sm text-muted"><?= Security::esc($n['projeto']) ?></td>
            <td data-label="Município / UF" class="text-sm"><?= Security::esc($n['municipio']) ?>/<?= Security::esc($n['estado']) ?></td>
            <td data-label="Alunos"><?= $n['total_alunos'] ?><?= $n['vagas'] !== null ? ' de ' . $n['vagas'] . ' vagas' : '' ?><?php if ($n['total_espera']): ?><div class="text-xs text-muted"><?= $n['total_espera'] ?> na espera</div><?php endif; ?></td>
            <td data-label="Professores"><?= $n['total_professores'] ?></td>
            <td data-label="Status"><span class="badge <?= $n['status'] === 'ativo' ? 'badge-verde' : 'badge-cinza' ?>"><?= $n['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?></span></td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <a href="<?= Security::esc(APP_URL) ?>/admin/nucleos/<?= $n['id'] ?>/editar" class="btn btn-outline btn-sm">
                  <?= Icone::svg('pencil-simple') ?>
                  Editar
                </a>
                <?php if ($n['status'] === 'ativo'): ?>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/nucleos/<?= $n['id'] ?>/inativar">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm btn-remover"
                    data-confirm="Inativar o núcleo '<?= Security::esc($n['nome']) ?>'? Os dados dos alunos serão preservados.">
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
          <a href="?page=<?= $i ?><?= $q ? '&q=' . urlencode($q) : '' ?><?= $projetoId ? '&projeto_id=' . $projetoId : '' ?>"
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
