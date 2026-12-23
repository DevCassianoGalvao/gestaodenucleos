<?php
$pageTitle  = 'Pagamentos';
$activePage = 'despesas';
$brl = fn($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$v   = fn($k) => Security::esc($old[$k] ?? '');
$sel = function (string $nome, string $rot, array $ops, string $vazio) use ($old): void { ?>
  <div class="form-group"><label class="form-label" for="<?= $nome ?>"><?= $rot ?></label><select id="<?= $nome ?>" name="<?= $nome ?>" class="form-control"><option value=""><?= $vazio ?></option><?php foreach ($ops as $k => $r): ?><option value="<?= $k ?>" <?= (string) ($old[$nome] ?? '') === (string) $k ? 'selected' : '' ?>><?= Security::esc($r) ?></option><?php endforeach; ?></select></div>
<?php };
ob_start();
?>
<div class="page-header"><h1 class="page-title">Pagamentos</h1><p class="page-desc">Equipe e demais despesas de cada termo, com documento e comprovante</p></div>
<?php if (!$termo): ?><div class="card"><div class="empty-state"><p>Cadastre primeiro o termo de fomento do projeto.</p><a class="btn btn-primary mt-4" href="<?= Security::esc(APP_URL) ?>/admin/projetos">Ir para Projetos</a></div></div><?php else: ?>
<form method="GET" class="flex gap-3 flex-wrap mb-4" style="align-items:end">
  <div style="flex:1;min-width:220px;max-width:460px"><label class="form-label" for="termo">Termo</label><select id="termo" name="termo" class="form-control" onchange="this.form.submit()"><?php foreach ($termos as $t): ?><option value="<?= $t['id'] ?>" <?= $t['id'] === $termo['id'] ? 'selected' : '' ?>><?= Security::esc($t['projeto'] . ': ' . ($t['numero'] ?: 'termo #' . $t['id'])) ?></option><?php endforeach; ?></select></div>
  <a class="btn btn-outline" href="<?= Security::esc(APP_URL) ?>/admin/despesas/exportar?termo=<?= $termo['id'] ?>">Baixar planilha</a>
</form>

<div class="card mb-6"><div class="card-body"><dl class="campos" style="margin:0">
  <div><dt>Total lançado</dt><dd><?= $brl($total) ?></dd></div>
  <?php if ($termo['valor_vigente'] !== null): ?><div><dt>Valor do termo</dt><dd><?= $brl($termo['valor_vigente']) ?></dd></div><div><dt>Saldo</dt><dd<?= $total > $termo['valor_vigente'] ? ' style="color:var(--vermelho)"' : '' ?>><?= $brl($termo['valor_vigente'] - $total) ?></dd></div><?php endif; ?>
  <?php foreach ($porCategoria as $k => $x): ?><div><dt><?= Prestacao::CATEGORIAS[$k] ?? Security::esc($k) ?></dt><dd><?= $brl($x) ?></dd></div><?php endforeach; ?>
</dl></div></div>

<?php if ($edita): ?>
<details class="card mb-6" <?= $old || !$despesas ? 'open' : '' ?>><summary class="card-header" style="cursor:pointer"><strong>Lançar pagamento</strong></summary>
<form method="POST" enctype="multipart/form-data" action="<?= Security::esc(APP_URL) ?>/admin/despesas" class="card-body"><?= Security::csrfField() ?><input type="hidden" name="termo_id" value="<?= $termo['id'] ?>">
  <div class="grid grid-3">
    <?php $sel('categoria', 'Categoria', Prestacao::CATEGORIAS, 'Selecione'); $sel('usuario_id', 'Pessoa da equipe', array_column($pessoas, 'nome', 'id'), 'Não é da equipe'); ?>
    <div class="form-group"><label class="form-label" for="fv">Favorecido</label><input id="fv" name="favorecido" class="form-control" maxlength="180" value="<?= $v('favorecido') ?>" placeholder="Em branco, usa a pessoa da equipe"></div>
    <div class="form-group"><label class="form-label" for="de">Descrição</label><input id="de" name="descricao" class="form-control" maxlength="255" required value="<?= $v('descricao') ?>"></div>
    <div class="form-group"><label class="form-label" for="va">Valor (R$)</label><input id="va" name="valor" inputmode="decimal" class="form-control" required value="<?= $v('valor') ?>"></div>
    <div class="form-group"><label class="form-label" for="co">Mês de referência</label><input type="month" id="co" name="competencia" class="form-control" value="<?= $v('competencia') ?>"></div>
    <div class="form-group"><label class="form-label" for="dp">Data do pagamento</label><input type="date" id="dp" name="data_pagamento" class="form-control" value="<?= $v('data_pagamento') ?>"></div>
    <?php $sel('nucleo_id', 'Núcleo', array_column($nucleos, 'nome', 'id'), 'Projeto todo'); $sel('documento_tipo', 'Tipo de documento', Prestacao::COMPROVANTES, 'Selecione'); ?>
    <div class="form-group"><label class="form-label" for="nu">Número do documento</label><input id="nu" name="documento_numero" class="form-control" maxlength="60" value="<?= $v('documento_numero') ?>"></div>
    <div class="form-group"><label class="form-label" for="a1">RPA, nota ou recibo</label><input type="file" id="a1" name="documento" accept="application/pdf,image/*" class="form-control" data-max-arquivo="<?= $limites['arquivo'] ?>" data-max-total="<?= $limites['total'] ?>" data-max-qtd="1"></div>
    <div class="form-group"><label class="form-label" for="a2">Comprovante do pagamento</label><input type="file" id="a2" name="comprovante" accept="application/pdf,image/*" class="form-control" data-max-arquivo="<?= $limites['arquivo'] ?>" data-max-total="<?= $limites['total'] ?>" data-max-qtd="1"></div>
  </div>
  <button class="btn btn-primary" type="submit">Lançar pagamento</button>
</form></details>
<?php endif; ?>

<?php if ($despesas): ?><div class="card"><div class="table-wrap"><table class="responsive-table">
  <thead><tr><th>Pagamento</th><th>Favorecido</th><th>Categoria</th><th>Valor</th><th>Documentos</th><?php if ($edita): ?><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($despesas as $d): ?><tr>
    <td data-label="Pagamento"><?= $d['data_pagamento'] ? date('d/m/Y', strtotime($d['data_pagamento'])) : '<span class="badge badge-amarelo">Não pago</span>' ?><?= $d['competencia'] ? '<div class="text-xs text-muted">ref. ' . substr($d['competencia'], 5) . '/' . substr($d['competencia'], 0, 4) . '</div>' : '' ?></td>
    <td data-label="Favorecido" data-primary><?= Security::esc($d['favorecido']) ?><div class="text-xs text-muted"><?= Security::esc($d['descricao'] . ($d['nucleo'] ? ' · ' . $d['nucleo'] : '')) ?></div></td>
    <td data-label="Categoria"><?= Prestacao::CATEGORIAS[$d['categoria']] ?? '' ?></td><td data-label="Valor"><?= $brl($d['valor']) ?></td>
    <td data-label="Documentos"><?php foreach ([['documento_path', Prestacao::COMPROVANTES[$d['documento_tipo']] ?? 'Documento'], ['comprovante_path', 'Comprovante']] as [$c, $r]): ?><?php if ($d[$c]): ?><a href="<?= Security::esc(APP_URL . '/uploads/' . $d[$c]) ?>" target="_blank" rel="noopener" class="text-sm"><?= $r ?></a> <?php else: ?><span class="badge badge-amarelo">Falta <?= mb_strtolower($r) === 'rpa' ? 'RPA' : mb_strtolower($r) ?></span> <?php endif; endforeach; ?></td>
    <?php if ($edita): ?><td data-actions style="text-align:right"><form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/despesas/<?= $d['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="Excluir este pagamento e os arquivos dele?">Excluir</button></form></td><?php endif; ?>
  </tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
