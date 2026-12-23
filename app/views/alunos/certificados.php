<?php
$pageTitle  = 'Certificados';
$activePage = 'certificados';
$url = Security::esc(APP_URL);
$aptos = array_filter($alunos, fn($a) => $a['presencas'] > 0);
ob_start();
?>
<div class="page-header"><h1 class="page-title">Certificados</h1><p class="page-desc">Certificado ou declaração de participação em PDF, pronto para imprimir e assinar</p></div>
<?php if (!$nucleo): ?><div class="card"><div class="empty-state"><?= Icone::svg('certificate') ?><p>Nenhum núcleo disponível.</p></div></div><?php else: ?>

<form method="GET" class="card mb-4"><div class="card-header"><h2 class="card-title">1. Escolha o núcleo e o período</h2></div><div class="card-body">
  <?php if ($um): ?><input type="hidden" name="aluno" value="<?= $um ?>"><?php endif; ?>
  <div class="grid-3">
    <div class="form-group"><label class="form-label" for="nucleo">Núcleo</label><select id="nucleo" name="nucleo" class="form-control"><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= $n['id'] == $nucleo['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label class="form-label" for="inicio">De</label><input type="date" id="inicio" name="inicio" class="form-control" value="<?= $inicio ?>"></div>
    <div class="form-group"><label class="form-label" for="fim">Até</label><input type="date" id="fim" name="fim" class="form-control" value="<?= $fim ?>"></div>
  </div>
  <button class="btn btn-outline">Mostrar alunos</button>
</div></form>

<?php if (!$aptos): ?>
<div class="card"><div class="empty-state"><?= Icone::svg('certificate') ?><p>Nenhum aluno com presença nesse período.</p></div></div>
<?php else: ?>
<form method="POST" action="<?= $url ?>/certificados/pdf" id="formCert"><?= Security::csrfField() ?>
  <input type="hidden" name="nucleo" value="<?= $nucleo['id'] ?>"><input type="hidden" name="inicio" value="<?= $inicio ?>"><input type="hidden" name="fim" value="<?= $fim ?>">
  <div class="card mb-4"><div class="card-header"><h2 class="card-title">2. Marque os alunos</h2>
    <div class="flex gap-2"><button type="button" class="btn btn-outline btn-sm" data-marcar="1">Marcar todos</button><button type="button" class="btn btn-outline btn-sm" data-marcar="0">Desmarcar todos</button></div></div>
    <div class="card-body"><?php if (!$um): ?><p class="text-sm text-muted mb-4">Já vêm marcados os alunos com 75% de presença ou mais.</p><?php endif; ?>
    <div class="lista-marcar"><?php foreach ($aptos as $a): $pct = round($a['presencas'] / $a['aulas'] * 100); ?>
      <label><input type="checkbox" name="alunos[]" value="<?= $a['id'] ?>" <?= ($um ? $um === (int) $a['id'] : $pct >= 75) ? 'checked' : '' ?>><span><b><?= Security::esc($a['nome']) ?></b><small><?= $a['presencas'] ?> de <?= Texto::qtd((int) $a['aulas'], 'aula', 'aulas') ?> (<?= $pct ?>%)</small></span></label>
    <?php endforeach; ?></div></div>
  </div>
  <div class="card"><div class="card-header"><h2 class="card-title">3. Quem assina</h2></div><div class="card-body">
    <div class="grid-2">
      <div class="form-group"><label class="form-label" for="assina">Nome</label><input id="assina" name="assina" class="form-control" maxlength="80" value="<?= Security::esc($nucleo['responsavel_nome'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label" for="cargo">Cargo</label><input id="cargo" name="cargo" class="form-control" maxlength="80" placeholder="Ex: Coordenação do projeto"></div>
    </div>
    <p class="text-sm text-muted mb-4">O <b>certificado</b> é para entregar ao aluno. A <b>declaração</b> traz a frequência e serve para escola, trabalho ou benefício.</p>
    <div class="flex gap-3 flex-wrap"><button class="btn btn-primary" name="tipo" value="certificado"><?= Icone::svg('certificate') ?>Baixar certificados</button><button class="btn btn-outline" name="tipo" value="declaracao"><?= Icone::svg('file-text') ?>Baixar declarações</button></div>
  </div></div>
</form>
<script>
document.querySelectorAll('[data-marcar]').forEach(function (b) {
  b.addEventListener('click', function () { document.querySelectorAll('#formCert [name="alunos[]"]').forEach(function (c) { c.checked = b.dataset.marcar === '1'; }); });
});
</script>
<?php endif; endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
