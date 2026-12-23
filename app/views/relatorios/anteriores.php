<?php
$pageTitle  = 'Relatórios anteriores';
$activePage = 'relatorios_periodo';
$url = Security::esc(APP_URL);
$v   = fn(string $k) => Security::esc($old[$k] ?? '');
$err = function (string $k) use ($errors): void { if (isset($errors[$k])) echo '<div class="form-error">' . Security::esc($errors[$k]) . '</div>'; };
ob_start();
?>
<div class="page-header">
  <div>
    <a class="voltar" href="<?= $url ?>/relatorios"><?= Icone::svg('arrow-left') ?> Relatórios</a>
    <h1 class="page-title">Relatórios anteriores</h1>
    <p class="page-desc">Relatórios feitos antes do sistema, guardados para consulta.</p>
  </div>
  <div class="page-actions"><?php $importar = 'relatorios'; require ROOT_PATH . '/app/views/components/importar.php'; ?></div>
</div>

<?php if ($destinos): ?>
<details class="card mb-6"<?= $errors ? ' open' : '' ?>><summary class="card-header"><h2 class="card-title">Guardar um relatório</h2></summary>
<form method="POST" action="<?= $url ?>/relatorios/anteriores" enctype="multipart/form-data" class="card-body"><?= Security::csrfField() ?>
  <div class="grid-2">
    <div class="form-group"><label class="form-label" for="titulo">Título</label><input id="titulo" name="titulo" class="form-control" maxlength="200" required value="<?= $v('titulo') ?>" placeholder="Ex: Relatório mensal de março"><?php $err('titulo'); ?></div>
    <div class="form-group"><label class="form-label" for="destino">De qual projeto ou núcleo</label><select id="destino" name="destino" class="form-control" required><?php if (count($destinos) > 1): ?><option value="">Selecione</option><?php endif; ?><?php foreach ($destinos as $k => $r): ?><option value="<?= $k ?>" <?= ($old['destino'] ?? '') === $k ? 'selected' : '' ?>><?= Security::esc($r) ?></option><?php endforeach; ?></select><?php $err('destino'); ?></div>
    <div class="form-group"><label class="form-label" for="pi">Início do período</label><input type="date" id="pi" name="periodo_inicio" class="form-control" required value="<?= $v('periodo_inicio') ?>"><?php $err('periodo'); ?></div>
    <div class="form-group"><label class="form-label" for="pf">Fim do período</label><input type="date" id="pf" name="periodo_fim" class="form-control" required value="<?= $v('periodo_fim') ?>"></div>
  </div>
  <div class="form-group"><label class="form-label" for="arq">Arquivo em PDF ou foto</label><input type="file" id="arq" name="arquivo" class="form-control" required accept="application/pdf,image/*"><p class="form-hint">Está em Word? Abra, escolha "Salvar como" e o tipo PDF.</p><?php $err('arquivo'); ?></div>
  <div class="form-group"><label class="form-label" for="resumo">Resumo (se quiser)</label><textarea id="resumo" name="resumo" rows="3" class="form-control"><?= $v('resumo') ?></textarea></div>
  <button type="submit" class="btn btn-primary">Guardar relatório</button>
</form></details>
<?php endif; ?>

<div class="card">
<?php if (!$lista): ?><div class="empty-state"><?= Icone::svg('archive') ?><p>Nenhum relatório anterior guardado.</p></div><?php else: ?>
  <div class="card-body corpo-lista"><?php foreach ($lista as $r): $pode = Relatorio::podePreencher((int) $r['projeto_id'], $r['nucleo_id'] ? (int) $r['nucleo_id'] : null); ?>
    <div class="linha-bloco">
      <div class="forte"><?= Security::esc($r['titulo']) ?></div>
      <div class="text-sm text-muted"><?= Security::esc(ucfirst(Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim']))) ?> · <?= Security::esc($r['projeto'] . ($r['nucleo'] ? ': ' . $r['nucleo'] : '')) ?><?= $r['alunos'] !== null ? ' · ' . Texto::qtd((int) $r['alunos'], 'aluno', 'alunos') : '' ?><?= $r['aulas'] !== null ? ' · ' . Texto::qtd((int) $r['aulas'], 'aula', 'aulas') : '' ?></div>
      <?php if ($r['resumo']): ?><details class="mais"><summary>Ler o resumo</summary><p><?= nl2br(Security::esc($r['resumo'])) ?></p></details><?php endif; ?>
      <div class="flex gap-2 flex-wrap items-center mt-2">
        <?php if ($r['arquivo_path']): ?><a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="<?= $url ?>/uploads/<?= Security::esc($r['arquivo_path']) ?>"><?= Icone::svg('file-text') ?>Abrir arquivo</a><?php endif; ?>
        <?php if ($pode): ?>
        <form method="POST" action="<?= $url ?>/relatorios/anteriores/<?= $r['id'] ?>/arquivo" enctype="multipart/form-data"><?= Security::csrfField() ?><label class="btn btn-outline btn-sm"><?= Icone::svg('paperclip') ?><?= $r['arquivo_path'] ? 'Trocar arquivo' : 'Anexar arquivo' ?><input type="file" name="arquivo" class="so-leitor" accept="application/pdf,image/*" onchange="this.form.submit()"></label></form>
        <form method="POST" action="<?= $url ?>/relatorios/anteriores/<?= $r['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-danger btn-sm" data-confirm="Excluir este relatório e o arquivo dele?">Excluir</button></form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?></div>
  <?php if ($totalPages > 1): ?><div class="pagination pagination-links"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a class="page-item <?= $i === $page ? 'active' : '' ?>" href="?page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
<?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
