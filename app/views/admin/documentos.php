<?php
$pageTitle  = 'Documentos da equipe';
$activePage = 'documentos';
$hoje = date('Y-m-d');
ob_start();
?>
<div class="page-header"><h1 class="page-title">Documentos da equipe</h1><p class="page-desc">Certidões vencem em 6 meses, salvo outra validade informada. O aviso aparece 30 dias antes.</p></div>

<?php if ($edita): ?>
<form method="POST" enctype="multipart/form-data" action="<?= Security::esc(APP_URL) ?>/admin/documentos" class="card mb-6">
  <div class="card-header"><strong>Guardar documento</strong></div>
  <div class="card-body"><?= Security::csrfField() ?>
    <div class="grid grid-3">
      <div class="form-group"><label class="form-label" for="u">Pessoa</label><select id="u" name="usuario_id" class="form-control" required><option value="">Selecione</option><?php foreach ($pessoas as $p): ?><option value="<?= $p['id'] ?>"><?= Security::esc($p['nome']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label class="form-label" for="t">Documento</label><select id="t" name="tipo" class="form-control" required><option value="">Selecione</option><?php foreach (Prestacao::DOCUMENTOS as $k => [$r]): ?><option value="<?= $k ?>"><?= $r ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label class="form-label" for="ds">Descrição (opcional)</label><input id="ds" name="descricao" class="form-control" maxlength="180" placeholder="Ex: contrato até 30/09/2027"></div>
      <div class="form-group"><label class="form-label" for="em">Emissão</label><input type="date" id="em" name="emitido_em" class="form-control"></div>
      <div class="form-group"><label class="form-label" for="vl">Validade (opcional)</label><input type="date" id="vl" name="validade" class="form-control"></div>
      <div class="form-group"><label class="form-label" for="ar">Arquivo (PDF ou foto)</label><input type="file" id="ar" name="arquivo" required accept="application/pdf,image/*" class="form-control" data-max-arquivo="<?= $limites['arquivo'] ?>" data-max-total="<?= $limites['total'] ?>" data-max-qtd="1"></div>
    </div>
    <button class="btn btn-primary" type="submit">Guardar documento</button>
  </div>
</form>
<?php endif; ?>

<?php foreach ($pessoas as $p): $lista = $docs[$p['id']] ?? []; ?>
<div class="card mb-4"><div class="card-body">
  <strong><?= Security::esc($p['nome']) ?></strong>
  <span class="text-sm text-muted"><?= Security::esc(ucfirst(str_replace('_', ' ', $p['cargo'] ?: $p['perfil']))) ?></span>
  <?php if (!$lista): ?><p class="text-sm text-muted" style="margin:.375rem 0 0">Nenhum documento.</p><?php endif; ?>
  <?php foreach ($lista as $d): $venc = $d['atual'] && $d['validade']; ?>
    <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--cinza-borda);<?= $d['atual'] ? '' : 'opacity:.6' ?>">
      <div><a href="<?= Security::esc(APP_URL . '/uploads/' . $d['arquivo_path']) ?>" target="_blank" rel="noopener"><?= Prestacao::DOCUMENTOS[$d['tipo']][0] ?? Security::esc($d['tipo']) ?></a>
        <span class="text-sm text-muted"><?= Security::esc(implode(' · ', array_filter([$d['descricao'], $d['emitido_em'] ? 'emitido em ' . date('d/m/Y', strtotime($d['emitido_em'])) : '', $d['atual'] ? '' : 'versão anterior']))) ?></span></div>
      <div class="flex items-center gap-2">
        <?php if ($venc): $c = $d['validade'] < $hoje ? 'badge-vermelho' : ($d['validade'] <= date('Y-m-d', strtotime('+30 days')) ? 'badge-amarelo' : 'badge-verde'); ?><span class="badge <?= $c ?>"><?= $d['validade'] < $hoje ? 'Venceu' : 'Vence' ?> em <?= date('d/m/Y', strtotime($d['validade'])) ?></span><?php endif; ?>
        <?php if ($edita): ?><form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/documentos/<?= $d['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="Excluir este documento?">Excluir</button></form><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div></div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
