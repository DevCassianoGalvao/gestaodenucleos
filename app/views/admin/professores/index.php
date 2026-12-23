<?php
$pageTitle   = 'Equipe';
$activePage  = 'professores';

$professores = $data['membros'] ?? [];
$cargos      = $data['cargos']  ?? [];
$q           = $data['q']          ?? '';
$page        = $data['page']       ?? 1;
$total       = $data['total']      ?? 0;
$totalPages  = $data['totalPages'] ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Equipe</h1>
    <p class="page-desc"><?= $total ?> pessoa<?= $total !== 1 ? 's' : '' ?> na equipe (professores, coordenadores e demais colaboradores)</p>
  </div>
  <div class="page-actions">
    <?php $importar = 'equipe'; require ROOT_PATH . '/app/views/components/importar.php'; ?>
    <a href="<?= Security::esc(APP_URL) ?>/admin/professores/convite" class="btn btn-outline">
      <?= Icone::svg('link-simple') ?>
      Gerar convite de professor
    </a>
    <a href="<?= Security::esc(APP_URL) ?>/admin/professores/novo" class="btn btn-primary">
      <?= Icone::svg('user-plus') ?>
      Cadastrar pessoa
    </a>
  </div>
</div>

<!-- Search -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input type="search" name="q" value="<?= Security::esc($q) ?>"
             placeholder="Buscar por nome ou e-mail…"
             class="form-control" style="max-width:320px">
      <button type="submit" class="btn btn-outline">Buscar</button>
      <?php if ($q): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/professores" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <?php if (empty($professores)): ?>
    <div class="empty-state">
      <?= Icone::svg('users') ?>
      <p>Nenhuma pessoa encontrada.</p>
      <a href="<?= Security::esc(APP_URL) ?>/admin/professores/convite" class="btn btn-primary mt-4">Gerar convite de professor</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Pessoa</th>
            <th>Cargo</th>
            <th>Núcleos</th>
            <th>Última chamada</th>
            <th>Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($professores as $prof): ?>
          <?php
            $diasSemChamada = $prof['ultima_chamada']
              ? (int) round((time() - strtotime($prof['ultima_chamada'])) / 86400)
              : null;
            $inativoOperacional = $prof['perfil'] === 'professor' && ($diasSemChamada === null || $diasSemChamada > 14);
            $nucleos = array_values(array_filter(explode('||', $prof['nucleos'] ?? '')));
          ?>
          <tr>
            <td data-label="Pessoa" data-primary>
              <div class="flex items-center gap-3">
                <?php if ($prof['foto']): ?>
                  <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $prof['foto']) ?>" alt="" width="36" height="36"
                       loading="lazy">
                <?php else: ?>
                  <div class="avatar">
                    <?= Security::esc(mb_substr($prof['nome'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div class="forte"><?= Security::esc($prof['nome']) ?></div>
                  <div class="text-xs text-muted"><?= Security::esc($prof['email']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Cargo">
              <span class="badge <?= $prof['perfil'] === 'gestor' ? 'badge-azul' : 'badge-cinza' ?>">
                <?= Security::esc($cargos[$prof['cargo']] ?? ($prof['perfil'] === 'super_admin' ? 'Administração geral' : ucfirst($prof['perfil']))) ?>
              </span>
            </td>
            <td data-label="Núcleos">
              <?php if ($nucleos): ?>
                <div class="etiquetas">
                  <?php foreach ($nucleos as $nucleo): ?>
                    <span class="badge badge-cinza">
                      <?= Security::esc($nucleo) ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <span class="text-sm text-muted">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Última chamada">
              <?php if ($prof['ultima_chamada']): ?>
                <span class="text-sm <?= $inativoOperacional ? 'text-muted' : '' ?>">
                  <?= date('d/m/Y', strtotime($prof['ultima_chamada'])) ?>
                </span>
                <?php if ($inativoOperacional): ?>
                  <span class="badge badge-vermelho">Inativo</span>
                <?php endif; ?>
              <?php elseif ($prof['perfil'] === 'professor'): ?>
                <span class="badge badge-cinza">Sem chamadas</span>
              <?php else: ?>
                <span class="text-sm text-muted">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Status"><span class="badge <?= $prof['status'] === 'ativo' ? 'badge-verde' : 'badge-cinza' ?>"><?= $prof['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?></span></td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <?php if ((int) $prof['id'] === Auth::id()): ?>
                <a href="<?= Security::esc(APP_URL) ?>/conta" class="btn btn-outline btn-sm"><?= Icone::svg('user') ?> Meus dados</a>
                <?php endif; ?>
                <?php if ($prof['gerenciavel'] && $prof['perfil'] !== 'super_admin'): ?>
                <a href="<?= Security::esc(APP_URL) ?>/admin/professores/<?= $prof['id'] ?>/editar" class="btn btn-outline btn-sm">
                  <?= Icone::svg('pencil-simple') ?>
                  Editar
                </a>
                <?php if ($prof['status'] !== 'ativo'): ?>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/professores/<?= $prof['id'] ?>/reativar">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm"><?= Icone::svg('check-circle') ?> Reativar</button>
                </form>
                <?php elseif ((int) $prof['id'] !== Auth::id()): ?>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/professores/<?= $prof['id'] ?>/inativar">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm btn-remover"
                    data-confirm="Inativar '<?= Security::esc($prof['nome']) ?>'? O histórico é preservado.">
                    <?= Icone::svg('eye-slash') ?>
                    Inativar
                  </button>
                </form>
                <?php endif; ?>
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
