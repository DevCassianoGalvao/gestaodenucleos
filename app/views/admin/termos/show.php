<?php
$pageTitle  = 'Termo de Fomento';
$activePage = 'projetos';
$url  = APP_URL . '/admin/termos/' . $termo['id'];
$dt   = fn($d) => $d ? date('d/m/Y', strtotime($d)) : 'Não informado';
$brl  = fn($v) => $v === null ? 'Não informado' : 'R$ ' . number_format((float) $v, 2, ',', '.');
$excluir = function (string $tipo, int $id) use ($url, $edita): void {
    if (!$edita) return; ?>
  <form method="POST" action="<?= Security::esc($url) ?>/itens/excluir" style="display:inline"><?= Security::csrfField() ?>
    <input type="hidden" name="tipo" value="<?= $tipo ?>"><input type="hidden" name="item_id" value="<?= $id ?>">
    <button class="btn btn-outline btn-sm" data-confirm="Excluir este item?">Excluir</button></form>
<?php };
ob_start();
?>
<div class="page-header">
  <a href="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $termo['projeto_id'] ?>/termos" class="text-sm text-muted" style="text-decoration:none">← Termos de Fomento</a>
  <h1 class="page-title" style="margin-top:.25rem"><?= $termo['numero'] ? Security::esc($termo['numero']) : 'Termo #' . $termo['id'] ?></h1>
  <p class="page-desc"><?= Security::esc($projetoNome) ?></p>
</div>

<div class="card mb-6"><div class="card-body">
  <dl class="campos" style="margin:0">
    <?php foreach ([
      ['Concedente', $termo['concedente'] ?: 'Não informado'], ['Processo', $termo['processo'] ?: 'Não informado'],
      ['Valor', $brl($termo['valor_vigente'])], ['Vigência', $dt($termo['data_inicio']) . ' a ' . $dt($termo['fim_vigente'])],
      ['Primeiro repasse', $dt($termo['primeiro_repasse'])],
    ] as [$a, $b]): ?><div><dt><?= $a ?></dt><dd><?= Security::esc($b) ?></dd></div><?php endforeach; ?>
  </dl>
  <?php if (Permissao::has((int) Auth::id(), 'termos_fomento.editar')): ?><a href="<?= Security::esc($url) ?>/editar" class="btn btn-outline btn-sm mt-4">Editar dados do termo</a><?php endif; ?>
</div></div>

<div class="card mb-6">
  <div class="card-header"><strong>Metas</strong></div>
  <div class="card-body">
    <?php if (!$metas): ?><p class="text-muted" style="margin-top:0">Nenhuma meta cadastrada. Elas aparecem no painel do professor e nos relatórios.</p><?php endif; ?>
    <?php foreach ($metas as $m): $i = Metas::INDICADORES[$m['indicador']] ?? ['', '', false]; ?>
      <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.625rem 0;border-bottom:1px solid var(--cinza-borda)">
        <div><strong><?= Security::esc($m['descricao']) ?></strong><div class="text-sm text-muted"><?= $m['indicador'] === 'livre' ? 'Resultado informado no relatório' : 'Calculada pelo sistema' ?></div></div>
        <div class="flex items-center gap-3"><span style="font-weight:700"><?= Security::esc(Metas::comUnidade((float) $m['valor'], $m['indicador'] === 'livre' ? (string) $m['unidade'] : $i[1])) ?></span><?php $excluir('meta', (int) $m['id']); ?></div>
      </div>
    <?php endforeach; ?>
    <?php if ($edita): ?>
    <form method="POST" action="<?= Security::esc($url) ?>/itens" class="flex gap-3 flex-wrap mt-4" style="align-items:end">
      <?= Security::csrfField() ?><input type="hidden" name="tipo" value="meta">
      <div style="flex:2;min-width:220px"><label class="form-label" for="indicador">Indicador</label><select id="indicador" name="indicador" class="form-control"><?php foreach (Metas::INDICADORES as $k => $i): ?><option value="<?= $k ?>"><?= $i[0] ?></option><?php endforeach; ?></select></div>
      <div style="width:110px"><label class="form-label" for="valor">Valor</label><input id="valor" name="valor" inputmode="decimal" class="form-control" required></div>
      <div style="flex:2;min-width:200px"><label class="form-label" for="descricao">Descrição (opcional)</label><input id="descricao" name="descricao" class="form-control" maxlength="255" placeholder="Como está no plano de trabalho"></div>
      <div style="width:130px"><label class="form-label" for="unidade">Unidade</label><input id="unidade" name="unidade" class="form-control" maxlength="40" placeholder="Só em outra meta"></div>
      <button class="btn btn-primary">Incluir meta</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-6">
  <div class="card-header"><strong>Prazos da prestação de contas</strong></div>
  <div class="card-body">
    <?php if (!$prazos): ?><p class="text-muted" style="margin-top:0">Nenhum prazo cadastrado. O sistema avisa a coordenação 30, 7 e 1 dia antes. Os prazos dos relatórios já são controlados pelos modelos.</p><?php endif; ?>
    <?php foreach ($prazos as $p): $dias = (int) floor((strtotime($p['data_limite']) - strtotime(date('Y-m-d'))) / 86400); ?>
      <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.625rem 0;border-bottom:1px solid var(--cinza-borda)">
        <div><strong><?= Security::esc($p['titulo']) ?></strong>
          <div class="text-sm text-muted"><?= $dt($p['data_limite']) ?><?= $p['observacoes'] ? ' · ' . Security::esc($p['observacoes']) : '' ?></div></div>
        <div class="flex items-center gap-2 flex-wrap">
          <?php if ($p['concluido_em']): ?><span class="badge badge-verde">Cumprido em <?= date('d/m/Y', strtotime($p['concluido_em'])) ?></span>
          <?php elseif ($dias < 0): ?><span class="badge badge-vermelho">Vencido há <?= -$dias ?> dia(s)</span>
          <?php else: ?><span class="badge <?= $dias <= 30 ? 'badge-amarelo' : 'badge-cinza' ?>"><?= $dias ? "Faltam $dias dia(s)" : 'Vence hoje' ?></span><?php endif; ?>
          <?php if ($edita): ?><form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/prazos/<?= $p['id'] ?>/concluir" style="display:inline"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm"><?= $p['concluido_em'] ? 'Reabrir' : 'Marcar cumprido' ?></button></form><?php endif; ?>
          <?php $excluir('prazo', (int) $p['id']); ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($edita): ?>
    <form method="POST" action="<?= Security::esc($url) ?>/itens" class="flex gap-3 flex-wrap mt-4" style="align-items:end">
      <?= Security::csrfField() ?><input type="hidden" name="tipo" value="prazo">
      <div style="flex:2;min-width:220px"><label class="form-label" for="titulo">O que entregar</label><input id="titulo" name="titulo" class="form-control" maxlength="180" required></div>
      <div style="width:170px"><label class="form-label" for="data_limite">Data limite</label><input type="date" id="data_limite" name="data_limite" class="form-control" required></div>
      <div style="flex:2;min-width:200px"><label class="form-label" for="obs">Observação (opcional)</label><input id="obs" name="observacoes" class="form-control"></div>
      <button class="btn btn-primary">Incluir prazo</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-header"><strong>Aditivos</strong></div>
  <div class="card-body">
    <?php if (!$termo['aditivos']): ?><p class="text-muted" style="margin-top:0">Nenhum aditivo.</p><?php endif; ?>
    <?php foreach ($termo['aditivos'] as $a): ?>
      <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.625rem 0;border-bottom:1px solid var(--cinza-borda)">
        <div><strong><?= Security::esc($a['numero']) ?></strong><div class="text-sm text-muted">
          <?= implode(' · ', array_filter([$a['data_assinatura'] ? 'assinado em ' . $dt($a['data_assinatura']) : '', $a['nova_data_fim'] ? 'vigência até ' . $dt($a['nova_data_fim']) : '', $a['novo_valor'] !== null ? 'novo valor ' . $brl($a['novo_valor']) : '', Security::esc($a['descricao'])])) ?></div></div>
        <?php $excluir('aditivo', (int) $a['id']); ?>
      </div>
    <?php endforeach; ?>
    <?php if ($edita): ?>
    <form method="POST" action="<?= Security::esc($url) ?>/itens" class="flex gap-3 flex-wrap mt-4" style="align-items:end">
      <?= Security::csrfField() ?><input type="hidden" name="tipo" value="aditivo">
      <div style="flex:1;min-width:150px"><label class="form-label" for="numero">Número</label><input id="numero" name="numero" class="form-control" maxlength="100" required></div>
      <div style="width:170px"><label class="form-label" for="da">Assinatura</label><input type="date" id="da" name="data_assinatura" class="form-control"></div>
      <div style="width:170px"><label class="form-label" for="nf">Nova data final</label><input type="date" id="nf" name="nova_data_fim" class="form-control"></div>
      <div style="width:170px"><label class="form-label" for="nv">Novo valor total (R$)</label><input id="nv" name="novo_valor" inputmode="decimal" class="form-control"></div>
      <div style="flex:2;min-width:200px"><label class="form-label" for="dd">Descrição (opcional)</label><input id="dd" name="descricao" class="form-control"></div>
      <button class="btn btn-primary">Registrar aditivo</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
