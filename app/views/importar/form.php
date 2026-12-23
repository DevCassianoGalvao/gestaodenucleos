<?php
$pageTitle  = 'Importar: ' . $titulo;
$activePage = Auth::perfil() === 'professor' ? 'alunos' : 'importar';
$url = Security::esc(APP_URL);
$rotulo = ['projeto' => 'Projeto', 'nucleo' => 'Núcleo'][$campo] ?? '';
ob_start();
?>
<div class="page-header">
  <div>
    <a class="voltar" href="<?= $url . (Auth::perfil() === 'professor' ? '/professor/alunos' : '/importar') ?>"><?= Icone::svg('arrow-left') ?> <?= Auth::perfil() === 'professor' ? 'Alunos' : 'Importar planilhas' ?></a>
    <h1 class="page-title">Importar: <?= $titulo ?></h1>
    <p class="page-desc"><?= $sobre ?></p>
  </div>
  <div class="page-actions"><a href="<?= $url ?>/ajuda/<?= $artigo ?>" class="btn btn-outline"><?= Icone::svg('question') ?>Como importar</a></div>
</div>

<ol class="importar-etapas">
  <li class="card"><div class="card-body">
    <h2 class="card-title">Baixe o modelo</h2>
    <p class="text-muted">É uma planilha vazia, com os títulos certos e uma aba "Como preencher".</p>
    <a href="<?= $url ?>/importar/<?= $tipo ?>/modelo" class="btn btn-outline mt-2"><?= Icone::svg('download-simple') ?>Baixar modelo</a>
  </div></li>

  <li class="card"><div class="card-body">
    <h2 class="card-title">Preencha com os seus dados</h2>
    <p class="text-muted">Copie e cole de onde estiver. Um registro por linha. Não mude os títulos da primeira linha.</p>

    <details class="mais importar-ia"><summary><?= Icone::svg('sparkle') ?>Meus dados estão em Word, PDF, foto ou outra planilha</summary>
      <p>Uma inteligência artificial, como ChatGPT, Claude ou Gemini, monta a planilha para você:</p>
      <ol class="ajuda-passos">
        <li><span>Toque em <b>Copiar texto para a IA</b>.</span></li>
        <li><span>Abra o ChatGPT, o Claude ou o Gemini, cole o texto e anexe o seu arquivo ou a foto.</span></li>
        <li><span>Baixe a planilha que ele criar, abra e confira se não falta ninguém.</span></li>
        <li><span>Volte aqui e envie na etapa 3.</span></li>
      </ol>
      <textarea id="textoIa" class="form-control importar-prompt" rows="7" readonly aria-label="Texto para a IA"><?= Security::esc($textoIa) ?></textarea>
      <div class="flex gap-2 flex-wrap mt-2"><button type="button" class="btn btn-primary" id="copiarIa"><?= Icone::svg('copy') ?><span>Copiar texto para a IA</span></button>
        <a href="<?= $url ?>/ajuda/converter-com-ia" class="btn btn-outline"><?= Icone::svg('question') ?>Ver com mais detalhes</a></div>
      <div class="alert alert-warning mt-4"><?= Icone::svg('warning-circle') ?><span>Dados de crianças pedem cuidado. Envie à IA só o necessário, deixe de fora informações de saúde e confirme com a coordenação se pode usar.</span></div>
    </details>

    <details class="mais"><summary>Ver o que vai em cada coluna</summary>
      <?php foreach ($colunas as $aba => $cols): ?>
      <?php if (count($colunas) > 1): ?><p class="form-secao">Aba <?= ImportacaoModelo::TIPOS[$aba][0] ?></p><?php endif; ?>
      <div class="table-wrap"><table class="responsive-table"><thead><tr><th>Coluna</th><th>Como preencher</th><th>Exemplo</th></tr></thead><tbody>
        <?php foreach ($cols as [$t, $obrig, $como, $ex]): ?>
        <tr><td data-label="Coluna" data-primary><?= $t ?><?= $obrig === true ? ' <span class="badge badge-azul">obrigatória</span>' : '' ?></td><td data-label="Como preencher"><?= Security::esc($como) ?></td><td data-label="Exemplo" class="text-muted"><?= Security::esc($ex) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <?php endforeach; ?>
    </details>
  </div></li>

  <li class="card"><div class="card-body">
    <h2 class="card-title">Envie e confira</h2>
    <p class="text-muted mb-4">Nada é gravado agora. Primeiro o sistema mostra o que vai entrar.</p>
    <form method="POST" action="<?= $url ?>/importar/<?= $tipo ?>" enctype="multipart/form-data">
      <?= Security::csrfField() ?>
      <?php if ($campo && count($opcoes) === 1): ?>
        <input type="hidden" name="<?= $campo ?>" value="<?= array_key_first($opcoes) ?>"><p class="mb-4"><?= $rotulo ?>: <b><?= Security::esc(reset($opcoes)) ?></b></p>
      <?php elseif ($campo && $opcoes): ?>
        <div class="form-group"><label class="form-label" for="padrao"><?= $rotulo ?></label>
          <select id="padrao" name="<?= $campo ?>" class="form-control"><option value="">Está escrito na planilha</option><?php foreach ($opcoes as $id => $n): ?><option value="<?= $id ?>" <?= $id === $escolhido ? 'selected' : '' ?>><?= Security::esc($n) ?></option><?php endforeach; ?></select>
          <p class="form-hint">Se a planilha toda é de um só, escolha aqui e deixe a coluna em branco.</p></div>
      <?php elseif ($campo): ?>
        <div class="alert alert-warning mb-4"><?= Icone::svg('warning-circle') ?><span>Ainda não há <?= mb_strtolower($rotulo) ?> cadastrado. Cadastre ou importe antes de enviar esta planilha.</span></div>
      <?php endif; ?>
      <div class="form-group"><label class="form-label" for="planilha">Sua planilha (.xlsx ou .csv)</label>
        <input type="file" id="planilha" name="planilha" class="form-control" required accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" data-max="<?= $limite ?>"></div>
      <button type="submit" class="btn btn-primary"><?= Icone::svg('file-arrow-up') ?>Enviar e conferir</button>
    </form>
  </div></li>
</ol>
<script>
(function () {
  var b = document.getElementById('copiarIa'), t = document.getElementById('textoIa'), r = b.querySelector('span');
  b.addEventListener('click', function () {
    function feito() { r.textContent = 'Texto copiado'; setTimeout(function () { r.textContent = 'Copiar texto para a IA'; }, 2500); }
    function antigo() { t.focus(); t.select(); if (document.execCommand('copy')) feito(); }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(t.value).then(feito, antigo); else antigo();
  });
  var p = document.getElementById('planilha');
  p.addEventListener('change', function () {
    var f = p.files[0]; p.setCustomValidity('');
    if (f && f.size > +p.dataset.max) { p.setCustomValidity('A planilha passa de ' + Math.floor(p.dataset.max / 1048576) + ' MB. Divida em duas.'); p.reportValidity(); }
  });
})();
</script>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
