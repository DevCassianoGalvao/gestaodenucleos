<?php
$pageTitle  = $r['modelo_nome'];
$activePage = 'relatorios_periodo';
$url        = APP_URL . '/relatorios/' . $r['id'];
[$stLabel, $stClasse] = Relatorio::STATUS[$r['status']];
$devolucao = null;
foreach ($r['eventos'] as $e) if ($e['acao'] === 'devolvido') $devolucao = $e;
ob_start();
?>
<div class="page-header">
  <a href="<?= Security::esc(APP_URL) ?>/relatorios" class="text-sm text-muted" style="text-decoration:none">← Relatórios</a>
  <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;margin-top:.25rem">
    <div>
      <h1 class="page-title"><?= Security::esc($r['modelo_nome']) ?></h1>
      <p class="page-desc"><?= Security::esc(($r['nucleo_nome'] ?? $r['projeto_nome']) . ' · ' . Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim'])) ?></p>
      <span class="badge <?= $stClasse ?>"><?= $stLabel ?></span>
    </div>
    <a href="<?= Security::esc($url) ?>/pdf" target="_blank" rel="noopener" class="btn btn-outline"><i data-lucide="file-down" style="width:16px;height:16px"></i> <?= $r['status'] === 'aprovado' ? 'Baixar PDF' : 'Ver prévia em PDF' ?></a>
  </div>
</div>

<?php if ($r['status'] === 'devolvido' && $devolucao): ?>
  <div class="alert alert-warning mb-4"><div><strong>Devolvido por <?= Security::esc($devolucao['nome']) ?>:</strong><br><span style="white-space:pre-line"><?= Security::esc($devolucao['comentario']) ?></span></div></div>
<?php endif; ?>

<?php if ($avalia): ?>
  <div class="card mb-6">
    <div class="card-header"><strong>Avaliar relatório</strong></div>
    <div class="card-body">
      <form method="POST" action="<?= Security::esc($url) ?>/avaliar">
        <?= Security::csrfField() ?>
        <input type="hidden" name="codigo" value="<?= Security::esc($r['codigo']) ?>">
        <div class="form-group">
          <label class="form-label" for="comentario">Comentário (obrigatório para devolver)</label>
          <textarea id="comentario" name="comentario" class="form-control" rows="3" placeholder="O que precisa ser corrigido"></textarea>
        </div>
        <div class="flex gap-3 flex-wrap">
          <button type="submit" name="acao" value="aprovar" class="btn btn-primary" data-confirm="Aprovar este relatório? Depois disso ele não pode mais ser alterado.">Aprovar</button>
          <button type="submit" name="acao" value="devolver" class="btn btn-outline">Devolver para correção</button>
        </div>
      </form>
    </div>
  </div>
<?php elseif ($r['status'] === 'enviado' && (int) $r['enviado_por'] === (int) Auth::id()): ?>
  <div class="alert alert-info mb-4"><span>Enviado. Aguardando a avaliação da coordenação.</span></div>
<?php endif; ?>

<?php if ($r['editavel']): ?>
  <div class="card mb-6">
    <div class="card-body">
      <?php if ($pendencias): ?>
        <strong>Falta para enviar</strong>
        <ul style="margin:.5rem 0 0;padding-left:1.25rem"><?php foreach ($pendencias as $p): ?><li><?= Security::esc($p) ?></li><?php endforeach; ?></ul>
      <?php else: ?>
        <strong style="color:var(--verde-sucesso)">Tudo pronto para enviar.</strong>
      <?php endif; ?>
      <?php if ($preenche): ?><p class="text-sm text-muted" style="margin:.5rem 0 0">Esta lista se atualiza quando você salva. Os números vêm das chamadas e atividades já registradas; para corrigir um número, corrija o registro.</p><?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php if ($preenche): ?><form method="POST" action="<?= Security::esc($url) ?>" enctype="multipart/form-data"><?= Security::csrfField() ?><?php endif; ?>

<?php foreach ($r['secoes'] as $i => $s):
  $c      = $r['conteudo'][$s['id']] ?? [];
  $fotos  = $r['fotos'][$s['id']] ?? [];
  $campo  = 's[' . Security::esc($s['id']) . ']';
  $edita  = $preenche && in_array($s['tipo'], ['texto', 'reuniao', 'fotos', 'metas'], true);
?>
  <section class="card mb-4">
    <div class="card-header"><h2 style="font-size:1rem;margin:0"><?= ($i + 1) . '. ' . Security::esc($s['titulo']) ?><?php if ($edita && !$s['obrigatorio']): ?> <span class="text-sm text-muted" style="font-weight:400">(opcional)</span><?php endif; ?></h2></div>
    <div class="card-body">
      <?php if ($preenche && $s['instrucao'] !== ''): ?><p class="text-sm text-muted" style="margin:0 0 .75rem"><?= Security::esc($s['instrucao']) ?></p><?php endif; ?>

      <?php if (!$edita): $blocos = Relatorio::blocos($r, $s); $recolhe = $preenche && in_array($s['tipo'], ['aulas', 'atividades'], true); ?>
        <?php if ($recolhe): ?><details><summary style="cursor:pointer;font-weight:600">Preenchida pelo sistema. Toque para conferir.</summary><div class="mt-4"><?php endif; ?>
        <?php require __DIR__ . '/_blocos.php'; ?>
        <?php if ($recolhe): ?></div></details><?php endif; ?>

      <?php elseif ($s['tipo'] === 'texto'): ?>
        <textarea name="<?= $campo ?>[texto]" class="form-control" rows="6" aria-label="<?= Security::esc($s['titulo']) ?>"><?= Security::esc($c['texto'] ?? '') ?></textarea>

      <?php elseif ($s['tipo'] === 'reuniao'): ?>
        <div class="form-group" style="max-width:220px">
          <label class="form-label" for="d<?= $i ?>">Data da reunião</label>
          <input type="date" id="d<?= $i ?>" name="<?= $campo ?>[data]" class="form-control" value="<?= Security::esc($c['data'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="t<?= $i ?>">O que foi tratado</label>
          <textarea id="t<?= $i ?>" name="<?= $campo ?>[texto]" class="form-control" rows="4"><?= Security::esc($c['texto'] ?? '') ?></textarea>
        </div>
        <?php if ($fotos): ?>
          <div class="fotos-grade mb-4">
            <?php foreach ($fotos as $f): ?>
              <label class="foto-opcao"><img loading="lazy" src="<?= Security::esc(APP_URL . '/uploads/' . $f['arquivo_path']) ?>" alt=""><span><input type="checkbox" name="remover[]" value="<?= $f['id'] ?>"> Remover ao salvar</span></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <label class="form-label" for="f<?= $i ?>">Fotos da reunião<?= $s['min_fotos'] ? " (mínimo {$s['min_fotos']})" : '' ?></label>
        <input type="file" id="f<?= $i ?>" name="f_<?= Security::esc($s['id']) ?>[]" accept="image/*" multiple class="form-control"
               data-max-arquivo="<?= $limites['arquivo'] ?>" data-max-total="<?= $limites['total'] ?>" data-max-qtd="<?= $limites['qtd'] ?>">

      <?php elseif ($s['tipo'] === 'fotos'): $marcadas = array_map('intval', array_column($fotos, 'evidencia_id')); ?>
        <input type="hidden" name="fotos_enviadas[<?= Security::esc($s['id']) ?>]" value="1">
        <?php if (!$disponiveis): ?>
          <p class="text-muted" style="margin:0"><?= $r['nucleo_id'] ? 'Nenhuma foto registrada nas aulas deste período. As fotos são enviadas em Atividades.' : 'Aparecem aqui as fotos escolhidas nos relatórios já aprovados dos núcleos.' ?></p>
        <?php else: ?>
          <p class="text-sm text-muted" style="margin:0 0 .75rem">Marque as fotos que entram no relatório<?= $s['min_fotos'] ? ", no mínimo {$s['min_fotos']}" : '' ?>. <span data-conta-fotos></span></p>
          <div class="fotos-grade" data-escolha-fotos>
            <?php foreach ($disponiveis as $f): ?>
              <label class="foto-opcao">
                <img loading="lazy" src="<?= Security::esc(APP_URL . '/uploads/' . $f['arquivo_path']) ?>" alt="">
                <span><input type="checkbox" name="escolhidas[<?= Security::esc($s['id']) ?>][]" value="<?= $f['id'] ?>" <?= in_array((int) $f['id'], $marcadas, true) ? 'checked' : '' ?>>
                <?= $r['nucleo_id'] ? '' : Security::esc($f['nucleo']) . ', ' ?><?= date('d/m', strtotime($f['data'])) ?>: <?= Security::esc(mb_strimwidth($f['descricao'], 0, 50, '…')) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      <?php elseif ($s['tipo'] === 'metas'): ?>
        <?php if (!$r['metas']): ?><p class="text-sm text-muted" style="margin:0">Nenhuma meta cadastrada no termo de fomento deste projeto.</p><?php endif; ?>
        <?php foreach ($r['metas'] as $m): $j = $c['metas'][$m['id']] ?? []; $mc = $campo . '[metas][' . $m['id'] . ']'; ?>
          <div style="padding:.75rem 0;border-bottom:1px solid var(--cinza-borda)">
            <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between">
              <div><strong><?= Security::esc($m['descricao']) ?></strong>
                <div class="text-sm text-muted">Previsto: <?= Security::esc($m['previsto']) ?><?= $m['alcancado'] !== '' ? ' · Alcançado: ' . Security::esc($m['alcancado']) : '' ?></div></div>
              <?php if ($m['atingida'] !== null): ?><span class="badge <?= $m['atingida'] ? 'badge-verde' : 'badge-amarelo' ?>"><?= $m['atingida'] ? 'Atingida' : 'Não atingida' ?></span><?php endif; ?>
            </div>
            <?php if ($m['indicador'] === 'livre'): ?>
              <input type="text" name="<?= $mc ?>[alcancado]" class="form-control mt-2" maxlength="200" placeholder="Resultado alcançado" aria-label="Resultado alcançado" value="<?= Security::esc($j['alcancado'] ?? '') ?>">
            <?php endif; ?>
            <?php if ($m['atingida'] !== true): ?>
              <textarea name="<?= $mc ?>[justificativa]" class="form-control mt-2" rows="2" aria-label="Justificativa" placeholder="Justificativa<?= $m['atingida'] === false && $s['obrigatorio'] ? '' : ' ou observação (opcional)' ?>"><?= Security::esc($j['justificativa'] ?? '') ?></textarea>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
<?php endforeach; ?>

<?php if ($preenche): ?>
  <div class="flex gap-3 flex-wrap mb-6">
    <button type="submit" name="acao" value="salvar" class="btn btn-secondary">Salvar rascunho</button>
    <button type="submit" name="acao" value="enviar" class="btn btn-primary" data-confirm="Enviar para aprovação? Você só poderá alterar se o relatório for devolvido.">Enviar para aprovação</button>
  </div>
</form>
<?php endif; ?>

<?php if ($r['eventos']): ?>
  <div class="card">
    <div class="card-header"><strong>Histórico</strong></div>
    <div class="card-body">
      <?php foreach ($r['eventos'] as $e): ?>
        <div class="text-sm" style="padding:.375rem 0"><strong><?= ucfirst(Security::esc($e['acao'])) ?></strong> por <?= Security::esc($e['nome']) ?>, <?= date('d/m/Y H:i', strtotime($e['criado_em'])) ?><?php if ($e['comentario']): ?><div class="text-muted" style="white-space:pre-line"><?= Security::esc($e['comentario']) ?></div><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
