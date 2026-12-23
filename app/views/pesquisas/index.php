<?php
$pageTitle  = 'Pesquisas de satisfação';
$activePage = 'pesquisas';
ob_start();
?>
<div class="page-header"><h1 class="page-title">Pesquisas de satisfação</h1><p class="page-desc">O aluno responde pelo link, sem login e sem informar o nome</p></div>

<?php if (!$projetos): ?><div class="card"><div class="empty-state"><p>Nenhum projeto no seu acesso.</p></div></div><?php else: ?>
<details class="card mb-6" <?= $pesquisas ? '' : 'open' ?>><summary class="card-header" style="cursor:pointer"><strong>Nova pesquisa</strong></summary>
<form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/pesquisas" class="card-body"><?= Security::csrfField() ?>
  <div class="grid grid-2">
    <div class="form-group"><label class="form-label" for="pj">Projeto</label><select id="pj" name="projeto_id" class="form-control" required><?php foreach ($projetos as $p): ?><option value="<?= $p['id'] ?>"><?= Security::esc($p['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label class="form-label" for="ti">Título</label><input id="ti" name="titulo" class="form-control" maxlength="180" required value="Pesquisa de satisfação"></div>
  </div>
  <div class="form-group"><label class="form-label" for="pe">Perguntas, uma por linha</label><textarea id="pe" name="perguntas" rows="6" class="form-control" required><?= Security::esc(implode("\n", PesquisaController::PADRAO)) ?></textarea><div class="form-hint">Cada uma recebe nota de 1 a 5. Não dá para mudar depois de criada.</div></div>
  <button class="btn btn-primary" type="submit">Criar pesquisa</button>
</form></details>
<?php endif; ?>

<?php foreach ($pesquisas as $q): $link = APP_URL . '/pesquisa/' . $q['token']; ?>
<div class="card mb-4"><div class="card-body">
  <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between">
    <div><strong><?= Security::esc($q['titulo']) ?></strong> <span class="badge <?= $q['status'] === 'aberta' ? 'badge-verde' : 'badge-cinza' ?>"><?= ucfirst($q['status']) ?></span>
      <div class="text-sm text-muted"><?= Security::esc($q['projeto']) ?> · <?= $q['respostas'] ?> resposta(s) · criada em <?= date('d/m/Y', strtotime($q['criado_em'])) ?></div></div>
    <div class="flex gap-2 flex-wrap"><a class="btn btn-secondary btn-sm" href="<?= Security::esc(APP_URL) ?>/admin/pesquisas/<?= $q['id'] ?>">Resultados</a>
      <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/pesquisas/<?= $q['id'] ?>/alternar"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm"><?= $q['status'] === 'aberta' ? 'Encerrar' : 'Reabrir' ?></button></form></div>
  </div>
  <?php if ($q['status'] === 'aberta'): ?><div class="mt-4"><label class="form-label" for="l<?= $q['id'] ?>">Link para os alunos</label><input id="l<?= $q['id'] ?>" class="form-control" readonly value="<?= Security::esc($link) ?>" onclick="this.select()"></div><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
