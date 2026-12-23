<?php
$pageTitle  = 'Termos de fomento';
$activePage = 'projetos';

$projeto = $data['projeto'] ?? [];
$termos  = $data['termos']  ?? [];

$statusLabel = [
    'ativo'     => ['Ativo',     'badge-verde'],
    'encerrado' => ['Encerrado', 'badge-cinza'],
    'suspenso'  => ['Suspenso',  'badge-amarelo'],
];

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="voltar"><?= Icone::svg('arrow-left') ?> Projetos</a>
    <h1 class="page-title">Termos de fomento</h1>
    <p class="page-desc"><?= Security::esc($projeto['nome'] ?? '') ?></p>
  </div>
  <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $projeto['id'] ?>/termos/novo" class="btn btn-primary">
    <?= Icone::svg('plus') ?>
    Novo termo
  </a>
</div>

<?php if (empty($termos)): ?>
  <div class="card">
    <div class="empty-state">
      <?= Icone::svg('file-text') ?>
      <p>Nenhum termo de fomento cadastrado para este projeto.</p>
    </div>
  </div>
<?php else: ?>
  <?php foreach ($termos as $t): [$label, $badge] = $statusLabel[$t['status']] ?? [$t['status'], 'badge-cinza']; ?>
    <div class="card mb-4">
      <div class="card-body">
        <div class="topo-item">
          <div>
            <div class="forte text-lg">
              <?= $t['numero'] ? Security::esc($t['numero']) : 'Termo #' . $t['id'] ?>
              <span class="badge <?= $badge ?>"><?= $label ?></span>
            </div>
            <?php if ($t['descricao']): ?><p class="text-sm text-muted mt-2"><?= Security::esc($t['descricao']) ?></p><?php endif; ?>
            <div class="text-sm text-muted mt-2">
              <?php if ($t['data_inicio'] || $t['data_fim']): ?>
                <?= $t['data_inicio'] ? date('d/m/Y', strtotime($t['data_inicio'])) : '?' ?>
                até
                <?= $t['fim_vigente'] ? date('d/m/Y', strtotime($t['fim_vigente'])) : '?' ?>
                <?= $t['fim_vigente'] !== $t['data_fim'] ? '(prorrogado)' : '' ?> ·
              <?php endif; ?>
              <?= $t['total_metas'] ? Texto::qtd((int) $t['total_metas'], 'meta', 'metas') : 'nenhuma meta cadastrada' ?>
            </div>
          </div>
          <div class="flex gap-2 flex-wrap">
            <a href="<?= Security::esc(APP_URL) ?>/admin/termos/<?= $t['id'] ?>" class="btn btn-primary btn-sm">Metas e prazos</a>
            <a href="<?= Security::esc(APP_URL) ?>/admin/termos/<?= $t['id'] ?>/editar" class="btn btn-outline btn-sm">
              <?= Icone::svg('pencil-simple') ?>
              Editar
            </a>
            <?php foreach (['ativo','suspenso','encerrado'] as $st): if ($st === $t['status']) continue; ?>
              <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/termos/<?= $t['id'] ?>/status">
                <?= Security::csrfField() ?>
                <input type="hidden" name="status" value="<?= $st ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?= ['ativo' => 'Reativar', 'suspenso' => 'Suspender', 'encerrado' => 'Encerrar'][$st] ?></button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>

        <hr class="divider">

        <div class="rotulo">Anexos</div>
        <?php if (!empty($t['anexos'])): ?>
          <ul class="lista-anexos mb-4">
            <?php foreach ($t['anexos'] as $a): ?>
              <li class="flex items-center justify-between gap-3">
                <a href="<?= Security::esc(APP_URL . '/uploads/' . $a['arquivo_path']) ?>" target="_blank" rel="noopener" class="text-sm anexo">
                  <?= Icone::svg('paperclip') ?>
                  <?= Security::esc($a['nome_arquivo']) ?>
                </a>
                <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/termos/anexos/<?= $a['id'] ?>/excluir">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm tom-erro" data-confirm="Remover este anexo?">
                    <?= Icone::svg('trash') ?>
                  </button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <form class="flex gap-2 items-center flex-wrap" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/termos/<?= $t['id'] ?>/anexos" enctype="multipart/form-data">
          <?= Security::csrfField() ?>
          <input type="file" name="arquivo" accept="application/pdf" class="form-control" style="max-width:320px">
          <button type="submit" class="btn btn-outline btn-sm">Anexar PDF</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
