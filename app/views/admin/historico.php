<?php
$pageTitle  = 'Aulas antigas';
$activePage = 'historico';
$v   = fn($k, $d = '') => Security::esc($old[$k] ?? $d);
$err = fn($k) => isset($errors[$k]) ? '<div class="form-error">' . Security::esc($errors[$k]) . '</div>' : '';
ob_start();
?>
<div class="page-header">
  <div>
  <h1 class="page-title">Aulas antigas</h1>
  <p class="page-desc">Lance aulas dadas antes do sistema. Só entra aula com comprovação; as outras ficam como lacuna no relatório.</p>
  </div>
  <div class="page-actions"><?php $importar = 'aulas'; $importarNucleo = $nucleo['id'] ?? null; require ROOT_PATH . '/app/views/components/importar.php'; ?></div>
</div>
<?php if (!$nucleo): ?><div class="card"><div class="empty-state"><p>Nenhum núcleo no seu acesso.</p></div></div><?php else: ?>
<form method="GET" class="flex gap-3 flex-wrap mb-4 alinha-base">
  <div class="campo-2"><label class="form-label" for="nucleo">Núcleo</label>
    <select id="nucleo" name="nucleo" class="form-control" onchange="this.form.submit()"><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= $n['id'] === $nucleo['id'] ? 'selected' : '' ?>><?= Security::esc($n['projeto'] . ': ' . $n['nome']) ?></option><?php endforeach; ?></select></div>
  <div><label class="form-label" for="mes">Mês</label><input type="month" id="mes" name="mes" class="form-control" max="<?= date('Y-m') ?>" value="<?= $mes ?>" onchange="this.form.submit()"></div>
  <noscript><button class="btn btn-outline">Ver</button></noscript>
</form>

<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Dias da grade sem registro (<?= count($lacunas) ?>)</h2></div>
  <div class="card-body">
    <?php if ($lacunas): ?>
      <p class="text-sm text-muted m-0">Pela grade de horários atual. Toque em um dia para preencher o formulário.</p>
      <div class="flex gap-2 flex-wrap"><?php foreach ($lacunas as $l): ?><button type="button" class="btn btn-outline btn-sm" data-lacuna='<?= Security::esc(json_encode([$l['data'], substr($l['horario_inicio'], 0, 5), substr($l['horario_fim'], 0, 5), $l['professor_id']])) ?>'><?= date('d/m', strtotime($l['data'])) ?>, <?= substr($l['horario_inicio'], 0, 5) ?></button><?php endforeach; ?></div>
    <?php else: ?><p class="text-muted m-0">Nenhum dia em aberto, ou o núcleo ainda não tem grade de horários cadastrada em Cronograma.</p><?php endif; ?>
  </div>
</div>

<form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/historico" enctype="multipart/form-data" class="card mb-6" id="formHist">
  <div class="card-header"><h2 class="card-title">Lançar aula</h2></div>
  <div class="card-body">
    <?= Security::csrfField() ?><input type="hidden" name="nucleo_id" value="<?= $nucleo['id'] ?>">
    <div class="grid grid-4">
      <div class="form-group"><label class="form-label" for="data">Data</label><input type="date" id="data" name="data" class="form-control" required max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= $v('data') ?>"><?= $err('data') ?></div>
      <div class="form-group"><label class="form-label" for="hi">Início</label><input type="time" id="hi" name="horario_inicio" class="form-control" required value="<?= $v('horario_inicio') ?>"><?= $err('horario') ?></div>
      <div class="form-group"><label class="form-label" for="hf">Fim</label><input type="time" id="hf" name="horario_fim" class="form-control" required value="<?= $v('horario_fim') ?>"></div>
      <div class="form-group"><label class="form-label" for="pr">Professor</label><select id="pr" name="professor_id" class="form-control" required><option value="">Selecione</option><?php foreach ($professores as $p): ?><option value="<?= $p['id'] ?>" <?= ($old['professor_id'] ?? (count($professores) === 1 ? $p['id'] : '')) == $p['id'] ? 'selected' : '' ?>><?= Security::esc($p['nome']) ?></option><?php endforeach; ?></select><?= $err('professor_id') ?></div>
    </div>
    <div class="form-group"><label class="form-label" for="desc">O que foi feito</label><textarea id="desc" name="descricao" rows="3" class="form-control" required><?= $v('descricao') ?></textarea><?= $err('descricao') ?></div>
    <div class="form-group"><label class="form-label" for="fonte">De onde vem a comprovação</label><input id="fonte" name="fonte" class="form-control" maxlength="255" required placeholder="Ex: lista assinada e fotos enviadas pela professora no WhatsApp" value="<?= $v('fonte') ?>"><?= $err('fonte') ?></div>
    <div class="form-group"><label class="form-label" for="fotos">Fotos da aula ou da lista assinada</label>
      <input type="file" id="fotos" name="fotos[]" accept="image/*" multiple required class="form-control" data-max-arquivo="<?= $limites['arquivo'] ?>" data-max-total="<?= $limites['total'] ?>" data-max-qtd="<?= $limites['qtd'] ?>"><?= $err('fotos') ?></div>

    <details <?= !empty($old['presenca']) || !empty($old['novos']) ? 'open' : '' ?>><summary class="forte">Lista de presença (se houver)</summary>
      <p class="text-sm text-muted">Marque só o que está na lista daquele dia. Quem ficar em branco não conta como falta. <button type="button" class="btn btn-outline btn-sm" id="todosP">Marcar todos presentes</button></p>
      <?php foreach ($alunos as $a): $m = $old['presenca'][$a['id']] ?? ''; ?>
        <div class="flex items-center gap-3 flex-wrap linha-item">
          <span><?= Security::esc($a['nome']) ?><?= $a['status'] === 'inativo' ? ' <span class="text-sm text-muted">(inativo)</span>' : '' ?></span>
          <span class="flex gap-3 text-sm"><?php foreach (['1' => 'Presente', '0' => 'Faltou', '' => 'Fora da lista'] as $k => $rot): ?><label><input type="radio" name="presenca[<?= $a['id'] ?>]" value="<?= $k ?>" <?= (string) $m === (string) $k ? 'checked' : '' ?>> <?= $rot ?></label><?php endforeach; ?></span>
        </div>
      <?php endforeach; ?>
      <div class="form-group mt-4"><label class="form-label" for="novos">Presentes que não estão no cadastro, um nome por linha</label><textarea id="novos" name="novos" rows="3" class="form-control"><?= $v('novos') ?></textarea><div class="form-hint">Entram no núcleo como inativos, para não contar nas inscrições atuais.</div></div>
    </details>
    <button type="submit" class="btn btn-primary mt-4">Lançar aula</button>
  </div>
</form>

<div class="card"><div class="card-header"><h2 class="card-title">Aulas do mês no sistema (<?= count($aulas) ?>)</h2></div>
<?php if ($aulas): ?><div class="table-wrap"><table class="responsive-table">
  <thead><tr><th>Data</th><th>Professor</th><th>Situação</th><th>Origem</th><th class="ta-r">Ação</th></tr></thead><tbody>
  <?php foreach ($aulas as $a): ?><tr>
    <td data-label="Data" data-primary><?= date('d/m', strtotime($a['data'])) . ', ' . substr($a['horario_inicio'], 0, 5) ?></td>
    <td data-label="Professor"><?= Security::esc($a['professor']) ?></td>
    <td data-label="Situação"><?= ucfirst(str_replace('_', ' ', $a['status'])) ?><?= $a['status'] === 'realizada' && !$a['chamada_id'] ? ', sem lista' : '' ?></td>
    <td data-label="Origem"><?= $a['lancamento_historico'] ? '<span class="badge badge-amarelo">Lançada depois</span> <span class="text-sm text-muted">' . Security::esc($a['lancado_por']) . ', ' . date('d/m/Y H:i', strtotime($a['criado_em'])) . ' · ' . Texto::qtd((int) $a['fotos'], 'foto', 'fotos') . ' · ' . Security::esc($a['fonte_historico']) . '</span>' : 'Registro do dia' ?></td>
    <td class="ta-r" data-label="Ação" data-actions><?php if ($a['lancamento_historico']): ?><form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/historico/<?= $a['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="Excluir este lançamento, com a lista e as fotos dele?">Excluir</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="card-body text-muted">Nenhuma aula neste mês.</div><?php endif; ?></div>
<script>
document.querySelectorAll('[data-lacuna]').forEach(function (b) { b.onclick = function () {
  var d = JSON.parse(b.dataset.lacuna), f = document.getElementById('formHist');
  f.data.value = d[0]; f.horario_inicio.value = d[1]; f.horario_fim.value = d[2]; if (d[3]) f.professor_id.value = d[3];
  f.scrollIntoView({ behavior: 'smooth' }); f.descricao.focus({ preventScroll: true });
}; });
document.getElementById('todosP').onclick = function () { document.querySelectorAll('input[name^="presenca"][value="1"]').forEach(function (r) { r.checked = true; }); };
</script>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
