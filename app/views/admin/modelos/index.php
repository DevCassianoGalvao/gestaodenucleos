<?php
$pageTitle  = 'Modelos de relatório';
$activePage = 'projetos';
$base = APP_URL . '/admin/projetos/' . $projeto['id'] . '/modelos/novo?base=';
ob_start();
?>
<div class="page-header">
  <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="text-sm text-muted" style="text-decoration:none">← Projetos</a>
  <h1 class="page-title" style="margin-top:.25rem">Modelos de relatório</h1>
  <p class="page-desc"><?= Security::esc($projeto['nome']) ?></p>
</div>

<?php foreach ($modelos as $m): $secoes = json_decode($m['secoes'], true) ?: []; ?>
  <div class="card mb-4"><div class="card-body flex gap-3 flex-wrap" style="justify-content:space-between">
    <div style="flex:1;min-width:240px">
      <strong><?= Security::esc($m['nome']) ?></strong> <?php if ($m['status'] === 'inativo'): ?><span class="badge badge-cinza">Desativado</span><?php endif; ?>
      <div class="text-sm text-muted"><?= $m['tipo'] === 'nucleo' ? 'Um por núcleo' : 'Um por projeto, reunindo os núcleos' ?> · <?= Relatorio::PERIODICIDADES[$m['periodicidade']][0] ?> · entrega em até <?= $m['prazo_dias'] ?> dias após o período · desde <?= date('d/m/Y', strtotime($m['primeiro_periodo'])) ?></div>
      <div class="text-sm" style="margin-top:.375rem"><?= Security::esc(implode(', ', array_column($secoes, 'titulo'))) ?></div>
    </div>
    <?php if ($edita): ?><div class="flex gap-2" style="align-items:start">
      <a href="<?= Security::esc(APP_URL) ?>/admin/modelos/<?= $m['id'] ?>/editar" class="btn btn-outline btn-sm">Editar</a>
      <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/modelos/<?= $m['id'] ?>/alternar"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm"><?= $m['status'] === 'ativo' ? 'Desativar' : 'Reativar' ?></button></form>
    </div><?php endif; ?>
  </div></div>
<?php endforeach; ?>

<?php if ($edita): ?>
<div class="card"><div class="card-header"><strong>Novo modelo</strong></div><div class="card-body">
  <p class="text-sm text-muted" style="margin-top:0">Escolha um ponto de partida. Seções, prazos e exigências podem ser alterados depois.</p>
  <div class="flex gap-3 flex-wrap">
    <a class="btn <?= $modelos ? 'btn-outline' : 'btn-primary' ?>" href="<?= Security::esc($base) ?>mensal">Mensal do núcleo</a>
    <a class="btn btn-outline" href="<?= Security::esc($base) ?>bimestral">Bimestral da coordenação</a>
    <a class="btn btn-outline" href="<?= Security::esc($base) ?>objeto">Execução do Objeto</a>
  </div>
  <?php if ($outros): ?>
    <form method="GET" action="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $projeto['id'] ?>/modelos/novo" class="flex gap-2 flex-wrap mt-4">
      <select name="base" class="form-control" style="max-width:380px" aria-label="Copiar de outro projeto"><?php foreach ($outros as $o): ?><option value="m<?= $o['id'] ?>"><?= Security::esc($o['projeto_nome'] . ': ' . $o['nome']) ?></option><?php endforeach; ?></select>
      <button class="btn btn-outline">Copiar de outro projeto</button>
    </form>
  <?php endif; ?>
</div></div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
