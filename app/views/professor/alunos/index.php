<?php
$pageTitle  = 'Alunos';
$activePage = 'alunos';

$alunos     = $data['alunos']      ?? [];
$q          = $data['q']           ?? '';
$status     = $data['status']      ?? 'ativo';
$page       = $data['page']        ?? 1;
$total      = $data['total']       ?? 0;
$totalPages = $data['totalPages']  ?? 1;
$conviteAtivo = $data['conviteAtivo'] ?? null;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Alunos</h1>
    <p class="page-desc"><?php $_v = $data['vagas']; ?><?= $_v['vagas'] !== null ? "{$_v['ativos']} de {$_v['vagas']} vagas ocupadas" : Texto::qtd($_v['ativos'], 'aluno ativo', 'alunos ativos') ?><?= $_v['espera'] ? ', ' . $_v['espera'] . ' na lista de espera' : '' ?></p>
  </div>
  <div class="page-actions">
    <?php $importar = 'alunos'; require ROOT_PATH . '/app/views/components/importar.php'; ?>
    <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/convite" class="btn btn-outline">
      <?= Icone::svg('link-simple') ?>
      Link de convite
    </a>
    <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/novo" class="btn btn-primary">
      <?= Icone::svg('user-plus') ?>
      Cadastrar aluno
    </a>
  </div>
</div>

<?php if ($conviteAtivo): ?>
<div class="alert alert-info mb-4">
  <?= Icone::svg('link-simple') ?>
  <span>Link de convite ativo — expira em <?= date('d/m/Y H:i', strtotime($conviteAtivo['expira_em'])) ?>.
    <a class="forte" href="<?= Security::esc(APP_URL) ?>/professor/alunos/convite">Gerenciar link</a>
  </span>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/app/views/components/seletor_nucleo.php'; ?>

<?php if ($_v['espera'] && $_v['livres'] !== 0): ?>
<div class="alert alert-info mb-4"><?= Icone::svg('info') ?><span>Há vaga livre e <?= Texto::qtd($_v['espera'], 'pessoa', 'pessoas') ?> na lista de espera. <a class="forte" href="?status=espera">Ver lista de espera</a></span></div>
<?php endif; ?>
<?php if ($data['incompletas'] && $status !== 'ficha'): ?>
<div class="alert alert-warning mb-4"><?= Icone::svg('warning') ?><span><?= Texto::qtd($data['incompletas'], 'aluno está com a ficha incompleta', 'alunos estão com a ficha incompleta') ?>. <a class="forte" href="?status=ficha">Ver quem falta</a></span></div>
<?php endif; ?>

<!-- Filters -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input type="search" name="q" value="<?= Security::esc($q) ?>"
             placeholder="Buscar por nome, e-mail ou telefone…"
             class="form-control" style="max-width:280px">
      <select name="status" class="form-control" style="max-width:180px" aria-label="Situação">
        <option value="ativo"   <?= $status === 'ativo'   ? 'selected' : '' ?>>Ativos</option>
        <option value="espera"  <?= $status === 'espera'  ? 'selected' : '' ?>>Lista de espera</option>
        <option value="ficha"   <?= $status === 'ficha'   ? 'selected' : '' ?>>Ficha incompleta</option>
        <option value="inativo" <?= $status === 'inativo' ? 'selected' : '' ?>>Inativos</option>
        <option value=""        <?= $status === ''        ? 'selected' : '' ?>>Todos</option>
      </select>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($q || $status !== 'ativo'): ?>
        <a href="<?= Security::esc(APP_URL) ?>/professor/alunos" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <?php if (empty($alunos)): ?>
    <div class="empty-state">
      <?= Icone::svg('users') ?>
      <p>Nenhum aluno encontrado.</p>
      <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/novo" class="btn btn-primary btn-sm mt-2">Cadastrar primeiro aluno</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Aluno</th>
            <th>Contato</th>
            <th>Nascimento</th>
            <th class="ta-c">Frequência</th>
            <th class="ta-c">Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($alunos as $a):
            $chamadas  = (int) $a['total_chamadas'];
            $presencas = (int) $a['total_presencas'];
            $pct = $chamadas > 0 ? round(($presencas / $chamadas) * 100) : null;

            if ($pct === null)      { $barClass = 'cinza'; }
            elseif ($pct >= 75)    { $barClass = 'verde'; }
            elseif ($pct >= 50)    { $barClass = 'amarelo'; }
            else                    { $barClass = 'vermelho'; }
          ?>
          <tr>
            <td data-label="Aluno" data-primary>
              <div class="flex items-center gap-3">
                <?php if ($a['foto']): ?>
                  <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $a['foto']) ?>"
                       alt="" width="36" height="36"
                       loading="lazy">
                <?php else: ?>
                  <div class="avatar">
                    <?= Security::esc(mb_substr($a['nome'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <a class="forte" href="<?= Security::esc(APP_URL) ?>/alunos/<?= $a['id'] ?>"><?= Security::esc($a['nome']) ?></a>
                  <?php if ($a['cidade']): ?>
                    <div class="text-xs text-muted"><?= Security::esc($a['cidade']) ?></div>
                  <?php endif; ?>
                  <?php if ($status === 'ficha'): ?><div class="text-xs tom-erro">Falta: <?= Security::esc(implode(', ', Aluno::falta($a))) ?></div><?php endif; ?>
                </div>
              </div>
            </td>
            <td data-label="Contato">
              <?php if ($a['telefone']): ?>
                <div class="text-sm"><?= Security::esc($a['telefone']) ?></div>
              <?php endif; ?>
              <?php if ($a['email']): ?>
                <div class="text-xs text-muted"><?= Security::esc($a['email']) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Nascimento">
              <?= $a['data_nascimento'] ? date('d/m/Y', strtotime($a['data_nascimento'])) : '—' ?>
            </td>
            <td class="ta-c" data-label="Frequência">
              <?php if ($pct !== null): ?>
                <div class="mini-barra">
                  <div class="health-bar">
                    <div class="health-bar-fill <?= $barClass ?>" style="width:<?= $pct ?>%"></div>
                  </div>
                  <div class="text-xs text-muted mt-1"><?= $pct ?>%</div>
                </div>
              <?php else: ?>
                <span class="text-xs text-muted">—</span>
              <?php endif; ?>
            </td>
            <td class="ta-c" data-label="Status">
              <span class="badge badge-<?= ['ativo' => 'verde', 'espera' => 'amarelo'][$a['status']] ?? 'cinza' ?>"><?= ['ativo' => 'Ativo', 'espera' => 'Em espera'][$a['status']] ?? 'Inativo' ?></span>
              <?php if ($a['status'] === 'espera' && $a['espera_desde']): ?><div class="text-xs text-muted mt-1">desde <?= date('d/m/Y', strtotime($a['espera_desde'])) ?></div><?php endif; ?>
            </td>
            <td class="ta-r" data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/<?= $a['id'] ?>/editar?nucleo=<?= (int) $a['nucleo_id'] ?>"
                   class="btn btn-outline btn-sm">Editar</a>
                <?php if ($a['status'] !== 'ativo'): ?>
                  <form method="POST" action="<?= Security::esc(APP_URL) ?>/alunos/<?= $a['id'] ?>/ativar" class="inline"><?= Security::csrfField() ?>
                    <button type="submit" class="btn btn-primary btn-sm"><?= $a['status'] === 'espera' ? 'Chamar para a turma' : 'Reativar' ?></button></form>
                <?php endif; ?>
                <?php if ($a['status'] !== 'inativo'): ?>
                  <form method="POST"
                        action="<?= Security::esc(APP_URL) ?>/professor/alunos/<?= $a['id'] ?>/inativar"
                        class="inline">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="nucleo_id" value="<?= (int) $a['nucleo_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"
                            data-confirm="<?= $a['status'] === 'espera' ? 'Tirar ' . Security::esc($a['nome']) . ' da lista de espera?' : 'Inativar ' . Security::esc($a['nome']) . '? O histórico é preservado.' ?>">
                      <?= $a['status'] === 'espera' ? 'Tirar da lista' : 'Inativar' ?>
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
    <div class="pagination pagination-links">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>&q=<?= urlencode($q) ?>&status=<?= urlencode($status) ?>"
           class="page-item <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
