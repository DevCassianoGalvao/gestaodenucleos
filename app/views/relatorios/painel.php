<?php
$pageTitle  = 'Relatórios';
$activePage = 'relatorios_periodo';
ob_start();
?>
<div class="page-header">
  <h1 class="page-title">Relatórios</h1>
  <p class="page-desc">Situação de cada núcleo por período</p>
</div>

<?php if (!$modelos): ?>
  <div class="card"><div class="empty-state">
    <p>Nenhum projeto seu tem modelo de relatório. O modelo define as seções, o prazo e as exigências de cada projeto.</p>
    <?php if (Permissao::has((int) Auth::id(), 'projetos.editar')): ?><a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="btn btn-primary mt-4">Ir para Projetos</a><?php endif; ?>
  </div></div>
<?php else: ?>

<?php require ROOT_PATH . '/app/views/components/alertas.php'; ?>

<?php if ($fila): ?>
  <div class="card mb-6">
    <div class="card-header"><strong>Aguardando sua avaliação (<?= count($fila) ?>)</strong></div>
    <div class="card-body" style="padding-top:.25rem;padding-bottom:.25rem">
      <?php foreach ($fila as $f): ?>
        <div class="flex items-center gap-3 flex-wrap" style="justify-content:space-between;padding:.75rem 0;border-bottom:1px solid var(--cinza-borda)">
          <div><strong><?= Security::esc($f['nucleo_nome'] ?? $f['modelo_nome']) ?></strong>
            <div class="text-sm text-muted"><?= Security::esc(ucfirst(Relatorio::rotulo($f['periodo_inicio'], $f['periodo_fim'])) . ' · enviado por ' . $f['enviado_nome']) ?> em <?= date('d/m H:i', strtotime($f['enviado_em'])) ?></div></div>
          <a href="<?= Security::esc(APP_URL) ?>/relatorios/<?= $f['id'] ?>" class="btn btn-primary btn-sm">Avaliar</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<form method="GET" class="flex gap-3 flex-wrap mb-4" style="align-items:end">
  <div style="flex:2;min-width:220px"><label class="form-label" for="modelo">Relatório</label>
    <select id="modelo" name="modelo" class="form-control" onchange="this.form.periodo.value='';this.form.submit()">
      <?php foreach ($modelos as $m): ?><option value="<?= $m['id'] ?>" <?= $modelo['id'] === $m['id'] ? 'selected' : '' ?>><?= Security::esc($m['projeto_nome'] . ': ' . $m['nome']) ?></option><?php endforeach; ?>
    </select></div>
  <div style="flex:1;min-width:180px"><label class="form-label" for="periodo">Período</label>
    <select id="periodo" name="periodo" class="form-control" onchange="this.form.submit()">
      <option value="" hidden></option>
      <?php foreach ($periodos as $p): ?><option value="<?= $p['inicio'] ?>" <?= $p === $periodo ? 'selected' : '' ?>><?= Security::esc(ucfirst($p['rotulo'])) ?></option><?php endforeach; ?>
    </select></div>
  <noscript><button class="btn btn-outline">Ver</button></noscript>
</form>

<?php if (!$periodo): ?>
  <div class="card"><div class="empty-state"><p>O primeiro período deste relatório começa em <?= date('d/m/Y', strtotime($modelo['primeiro_periodo'])) ?>.</p></div></div>
<?php else: ?>
  <?php if ($modelo['tipo'] === 'nucleo'): ?>
  <div class="grid grid-4 mb-4">
    <?php foreach ([['Aprovados', 'em_dia', 'var(--verde-sucesso)'], ['Aguardando aprovação', 'analise', 'var(--azul-medio)'], ['Pendentes', 'pendente', 'inherit'], ['Atrasados', 'atrasado', 'var(--vermelho)']] as [$rot, $k, $cor]): ?>
      <div class="stat-card"><div class="stat-label"><?= $rot ?></div><div class="stat-value" <?= $resumo[$k] ? "style=\"color:$cor\"" : '' ?>><?= $resumo[$k] ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="text-sm text-muted">Prazo de entrega: <?= date('d/m/Y', strtotime($periodo['limite'])) ?></p>
  <div class="card"><div class="table-wrap"><table class="responsive-table">
    <thead><tr><th><?= $modelo['tipo'] === 'nucleo' ? 'Núcleo' : 'Projeto' ?></th><?php if ($modelo['tipo'] === 'nucleo'): ?><th>Aulas</th><th>Frequência</th><th>Fotos</th><?php endif; ?><th>Situação</th><th style="text-align:right">Ação</th></tr></thead>
    <tbody>
    <?php foreach ($linhas as $l): $n = $l['nucleo']; ?>
      <tr>
        <td data-label="<?= $n ? 'Núcleo' : 'Projeto' ?>" data-primary><?= Security::esc($n['nome'] ?? $modelo['projeto_nome']) ?></td>
        <?php if ($n): ?>
          <td data-label="Aulas"><?= RelatorioDados::aulas($n) ?><?= $n['sem_registro'] ? ' <span class="badge badge-amarelo">' . $n['sem_registro'] . ' sem registro</span>' : '' ?></td>
          <td data-label="Frequência"><?= $n['frequencia'] === null ? '<span class="text-muted">Sem registro</span>' : $n['frequencia'] . '%' ?></td>
          <td data-label="Fotos"><?= $n['fotos'] ?></td>
        <?php endif; ?>
        <td data-label="Situação"><span class="badge <?= $l['situacao'][1] ?>"><?= $l['situacao'][0] ?></span></td>
        <td data-label="Ação" data-actions style="text-align:right"><?php $rel = $l['rel']; $modeloId = $modelo['id']; $nucleoId = $n['id'] ?? null; $inicio = $periodo['inicio']; $pode = Relatorio::podePreencher((int) $modelo['projeto_id'], $n ? (int) $n['id'] : null); require __DIR__ . '/_abrir.php'; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></div>
<?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
