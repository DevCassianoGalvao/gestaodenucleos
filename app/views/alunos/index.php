<?php
$pageTitle  = 'Alunos';
$activePage = 'alunos';
$url = Security::esc(APP_URL);
$rotulos = ['ativo' => 'Ativos', 'espera' => 'Lista de espera', 'ficha' => 'Ficha incompleta', 'inativo' => 'Inativos'];
ob_start();
?>
<div class="page-header"><div><h1 class="page-title">Alunos</h1><p class="page-desc"><?= Texto::qtd($total, 'aluno', 'alunos') ?> em “<?= $rotulos[$status] ?>”</p></div>
  <div class="page-actions"><?php $importar = 'alunos'; $importarNucleo = $nucleoId; require ROOT_PATH . '/app/views/components/importar.php'; ?></div></div>

<form method="GET" class="filtros search-form mb-4">
  <input type="search" name="q" value="<?= Security::esc($q) ?>" placeholder="Nome do aluno ou do responsável" aria-label="Buscar" class="form-control campo-busca">
  <select name="nucleo" class="form-control" aria-label="Núcleo"><option value="">Todos os núcleos</option><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= $n['id'] == $nucleoId ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option><?php endforeach; ?></select>
  <select name="status" class="form-control" aria-label="Situação"><?php foreach ($rotulos as $k => $r): ?><option value="<?= $k ?>" <?= $k === $status ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
  <button class="btn btn-outline">Filtrar</button>
</form>

<div class="card">
<?php if (!$alunos): ?>
  <div class="empty-state"><?= Icone::svg('student') ?><p><?= $status === 'espera' ? 'Ninguém na lista de espera.' : ($status === 'ficha' ? 'Todas as fichas estão completas.' : 'Nenhum aluno encontrado.') ?></p></div>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Aluno</th><th>Núcleo</th><th>Responsável</th><th><?= $status === 'espera' ? 'Na espera desde' : 'Ficha' ?></th><th></th></tr></thead><tbody>
    <?php foreach ($alunos as $i => $a): $falta = Aluno::falta($a); $idade = Aluno::idade($a['data_nascimento']); ?>
      <tr>
        <td data-label="Aluno" data-primary><a class="forte" href="<?= $url ?>/alunos/<?= $a['id'] ?>"><?= Security::esc($a['nome']) ?></a><?php if ($idade !== null): ?><div class="text-xs text-muted"><?= Texto::qtd($idade, 'ano', 'anos') ?></div><?php endif; ?></td>
        <td data-label="Núcleo"><?= Security::esc($nucleos[$a['nucleo_id']]['nome']) ?></td>
        <td data-label="Responsável"><?php if ($a['responsavel_nome']): ?><?= Security::esc($a['responsavel_nome']) ?><div class="text-xs text-muted"><?= Security::esc($a['responsavel_telefone'] ?? '') ?></div><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
        <?php if ($status === 'espera'): ?><td data-label="Na espera desde"><?= $a['espera_desde'] ? date('d/m/Y', strtotime($a['espera_desde'])) : '—' ?></td>
        <?php else: ?><td data-label="Ficha"><?php if ($falta): ?><span class="badge badge-amarelo">Incompleta</span><div class="text-xs text-muted mt-1">Falta <?= Security::esc(implode(', ', $falta)) ?></div><?php else: ?><span class="badge badge-verde">Completa</span><?php endif; ?></td><?php endif; ?>
        <td class="ta-r" data-actions><a class="btn btn-outline btn-sm" href="<?= $url ?>/alunos/<?= $a['id'] ?>">Ver ficha</a></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php if ($totalPages > 1): ?><div class="pagination pagination-links"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a class="page-item <?= $i === $page ? 'active' : '' ?>" href="?<?= Security::esc(http_build_query(['q' => $q, 'nucleo' => $nucleoId ?: '', 'status' => $status, 'page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
<?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
