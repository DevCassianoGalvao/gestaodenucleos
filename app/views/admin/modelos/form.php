<?php
$pageTitle  = $modelo['id'] ? 'Editar modelo' : 'Novo modelo';
$activePage = 'projetos';
$acao = $modelo['id'] ? '/admin/modelos/' . $modelo['id'] . '/editar' : '/admin/projetos/' . $projeto['id'] . '/modelos/novo';
$erro = fn($k) => isset($errors[$k]) ? '<div class="form-error">' . Security::esc($errors[$k]) . '</div>' : '';
$trava = $usados ? 'disabled' : '';

$linha = function (array $s, string $i): void {
    [$rot, $ajuda, , $foto, $soCons] = Relatorio::SECOES[$s['tipo']]; ?>
  <div class="secao-modelo" data-secao<?= $soCons ? ' data-so-consolidado' : '' ?>>
    <input type="hidden" name="secoes[<?= $i ?>][id]" value="<?= Security::esc($s['id']) ?>">
    <input type="hidden" name="secoes[<?= $i ?>][tipo]" value="<?= $s['tipo'] ?>">
    <div class="flex gap-2 flex-wrap items-center" style="justify-content:space-between">
      <div class="text-sm"><strong><?= $rot ?></strong> <span class="text-muted"><?= $ajuda ?></span></div>
      <div class="flex gap-2">
        <button type="button" class="btn btn-outline btn-sm" data-mover="-1" aria-label="Subir">↑</button>
        <button type="button" class="btn btn-outline btn-sm" data-mover="1" aria-label="Descer">↓</button>
        <button type="button" class="btn btn-outline btn-sm" data-tirar>Tirar</button>
      </div>
    </div>
    <div class="flex gap-3 flex-wrap mt-2" style="align-items:center">
      <input type="text" name="secoes[<?= $i ?>][titulo]" class="form-control" style="flex:1;min-width:200px" maxlength="120" aria-label="Título da seção" value="<?= Security::esc($s['titulo']) ?>">
      <?php if (in_array($s['tipo'], ['texto', 'reuniao', 'fotos', 'metas', 'nucleos'], true)): ?>
        <label class="text-sm"><input type="checkbox" name="secoes[<?= $i ?>][obrigatorio]" value="1" <?= $s['obrigatorio'] ? 'checked' : '' ?>> <?= match ($s['tipo']) { 'metas' => 'Exigir justificativa', 'nucleos' => 'Exigir relatórios aprovados', default => 'Obrigatória' } ?></label>
      <?php endif; ?>
      <?php if ($foto): ?><label class="text-sm">Mínimo de fotos <input type="number" min="0" max="50" name="secoes[<?= $i ?>][min_fotos]" class="form-control" style="width:80px;display:inline-block" value="<?= (int) $s['min_fotos'] ?>"></label><?php endif; ?>
    </div>
    <?php if (in_array($s['tipo'], ['texto', 'reuniao', 'fotos'], true)): ?>
      <input type="text" name="secoes[<?= $i ?>][instrucao]" class="form-control mt-2" maxlength="500" placeholder="Orientação para quem preenche (opcional)" aria-label="Orientação" value="<?= Security::esc($s['instrucao']) ?>">
    <?php endif; ?>
  </div>
<?php };
ob_start();
?>
<div class="page-header">
  <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $projeto['id'] ?>/modelos" class="text-sm text-muted" style="text-decoration:none">← Modelos de relatório</a>
  <h1 class="page-title" style="margin-top:.25rem"><?= $pageTitle ?></h1>
  <p class="page-desc"><?= Security::esc($projeto['nome']) ?></p>
</div>
<?php if ($usados): ?><div class="alert alert-info mb-4"><span>Este modelo já tem <?= $usados ?> relatório(s), por isso o tipo, a periodicidade e o início não mudam. Para mudar, desative este e crie outro.</span></div><?php endif; ?>

<form method="POST" action="<?= Security::esc(APP_URL . $acao) ?>" style="max-width:820px">
  <?= Security::csrfField() ?>
  <input type="hidden" name="base" value="<?= Security::esc($_GET['base'] ?? 'mensal') ?>">
  <div class="card mb-4"><div class="card-body">
    <div class="form-group"><label class="form-label" for="nome">Nome do relatório</label>
      <input id="nome" name="nome" class="form-control" maxlength="150" value="<?= Security::esc($modelo['nome']) ?>"><?= $erro('nome') ?></div>
    <div class="grid-2 grid">
      <div class="form-group"><label class="form-label" for="tipo">Quem entrega</label>
        <select id="tipo" name="tipo" class="form-control" <?= $trava ?>>
          <option value="nucleo" <?= $modelo['tipo'] === 'nucleo' ? 'selected' : '' ?>>Cada núcleo</option>
          <option value="consolidado" <?= $modelo['tipo'] === 'consolidado' ? 'selected' : '' ?>>A coordenação, reunindo os núcleos</option>
        </select></div>
      <div class="form-group"><label class="form-label" for="periodicidade">Periodicidade</label>
        <select id="periodicidade" name="periodicidade" class="form-control" <?= $trava ?>><?php foreach (Relatorio::PERIODICIDADES as $k => [$r]): ?><option value="<?= $k ?>" <?= $modelo['periodicidade'] === $k ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label class="form-label" for="primeiro_periodo">Início do primeiro período</label>
        <input type="date" id="primeiro_periodo" name="primeiro_periodo" class="form-control" value="<?= Security::esc($modelo['primeiro_periodo']) ?>" <?= $trava ?>><?= $erro('primeiro_periodo') ?></div>
      <div class="form-group"><label class="form-label" for="fim_periodo">Fim do último período (opcional)</label>
        <input type="date" id="fim_periodo" name="fim_periodo" class="form-control" value="<?= Security::esc($modelo['fim_periodo']) ?>"><?= $erro('fim_periodo') ?></div>
      <div class="form-group"><label class="form-label" for="prazo_dias">Prazo de entrega</label>
        <input type="number" min="0" max="365" id="prazo_dias" name="prazo_dias" class="form-control" value="<?= (int) $modelo['prazo_dias'] ?>"><div class="form-hint">Dias após o fim do período</div></div>
      <div class="form-group"><label class="form-label" for="min_fotos_aula">Mínimo de fotos por aula</label>
        <input type="number" min="0" max="20" id="min_fotos_aula" name="min_fotos_aula" class="form-control" value="<?= (int) $modelo['min_fotos_aula'] ?>"><div class="form-hint">0 = sem exigência. Vale para o relatório de cada núcleo.</div></div>
    </div>
  </div></div>

  <div class="card mb-4"><div class="card-header"><strong>Seções, na ordem em que aparecem</strong></div><div class="card-body">
    <?= $erro('secoes') ?>
    <div id="secoes"><?php foreach ($modelo['secoes'] as $i => $s) $linha($s, (string) $i); ?></div>
    <div class="flex gap-2 flex-wrap mt-4">
      <select id="novaSecao" class="form-control" style="max-width:280px" aria-label="Tipo da nova seção"><?php foreach (Relatorio::SECOES as $k => $x): ?><option value="<?= $k ?>"<?= $k === 'texto' ? ' selected' : '' ?>><?= $x[0] ?></option><?php endforeach; ?></select>
      <button type="button" id="incluirSecao" class="btn btn-outline">Incluir seção</button>
    </div>
  </div></div>
  <button type="submit" class="btn btn-primary">Salvar modelo</button>
</form>

<?php foreach (Relatorio::SECOES as $k => $x): ?><template data-modelo="<?= $k ?>"><?php $linha(['id' => '', 'tipo' => $k, 'titulo' => $x[0], 'obrigatorio' => true, 'min_fotos' => 0, 'instrucao' => ''], '__N__'); ?></template><?php endforeach; ?>
<script>
(function () {
  var lista = document.getElementById('secoes'), n = 1000;
  document.getElementById('incluirSecao').onclick = function () {
    var t = document.querySelector('template[data-modelo="' + document.getElementById('novaSecao').value + '"]');
    lista.insertAdjacentHTML('beforeend', t.innerHTML.replace(/__N__/g, n++));
    lista.lastElementChild.scrollIntoView({ block: 'center' });
  };
  lista.addEventListener('click', function (e) {
    var b = e.target.closest('button'), s = b && b.closest('[data-secao]');
    if (!s) return;
    if ('tirar' in b.dataset) { if (confirm('Tirar esta seção?')) s.remove(); }
    else if (b.dataset.mover === '-1' && s.previousElementSibling) lista.insertBefore(s, s.previousElementSibling);
    else if (b.dataset.mover === '1' && s.nextElementSibling) lista.insertBefore(s.nextElementSibling, s);
  });
  var tipo = document.getElementById('tipo');
  function so() { document.querySelectorAll('#novaSecao option[value=nucleos]').forEach(function (o) { o.disabled = tipo.value !== 'consolidado'; }); }
  tipo.onchange = so; so();
})();
</script>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
