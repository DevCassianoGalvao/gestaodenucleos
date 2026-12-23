<?php
$pageTitle  = 'Relatórios';
$activePage = 'relatorios_periodo';
ob_start();
?>
<div class="page-header">
  <div>
  <h1 class="page-title">Relatórios</h1>
  <p class="page-desc">Situação de cada núcleo por período</p>
  </div>
  <div class="page-actions"><a href="<?= Security::esc(APP_URL) ?>/relatorios/anteriores" class="btn btn-outline"><?= Icone::svg('archive') ?>Relatórios anteriores</a></div>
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
    <div class="card-header"><h2 class="card-title">Aguardando sua avaliação (<?= count($fila) ?>)</h2></div>
    <div class="card-body corpo-lista">
      <?php foreach ($fila as $f): ?>
        <div class="flex items-center gap-3 flex-wrap linha-item">
          <div><strong><?= Security::esc($f['nucleo_nome'] ?? $f['modelo_nome']) ?></strong>
            <div class="text-sm text-muted"><?= Security::esc(ucfirst(Relatorio::rotulo($f['periodo_inicio'], $f['periodo_fim'])) . ' · enviado por ' . $f['enviado_nome']) ?> em <?= date('d/m H:i', strtotime($f['enviado_em'])) ?></div></div>
          <a href="<?= Security::esc(APP_URL) ?>/relatorios/<?= $f['id'] ?>" class="btn btn-primary btn-sm">Avaliar</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<form method="GET" class="flex gap-3 flex-wrap mb-4 alinha-base">
  <div class="campo-2"><label class="form-label" for="modelo">Relatório</label>
    <select id="modelo" name="modelo" class="form-control" onchange="this.form.periodo.value='';this.form.submit()">
      <?php foreach ($modelos as $m): ?><option value="<?= $m['id'] ?>" <?= $modelo['id'] === $m['id'] ? 'selected' : '' ?>><?= Security::esc($m['projeto_nome'] . ': ' . $m['nome']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="campo-1"><label class="form-label" for="periodo">Período</label>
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
    <?php foreach ([['Aprovados', 'em_dia', 'check-circle'], ['Aguardando aprovação', 'analise', 'clock'], ['Pendentes', 'pendente', 'file-text'], ['Atrasados', 'atrasado', 'warning-circle']] as [$rot, $k, $ic]): ?>
      <div class="stat-card"><div class="stat-label"><?= Icone::svg($ic) ?><?= $rot ?></div><div class="stat-value<?= $k === 'atrasado' && $resumo[$k] ? ' tom-erro' : '' ?>"><?= $resumo[$k] ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="text-sm text-muted mb-3">Prazo de entrega: <?= date('d/m/Y', strtotime($periodo['limite'])) ?></p>
  <div class="card"><div class="table-wrap"><table class="responsive-table">
    <thead><tr><th><?= $modelo['tipo'] === 'nucleo' ? 'Núcleo' : 'Projeto' ?></th><?php if ($modelo['tipo'] === 'nucleo'): ?><th>Aulas</th><th>Frequência</th><th>Fotos</th><?php endif; ?><th>Situação</th><th class="ta-r">Ação</th></tr></thead>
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
        <td class="ta-r" data-label="Ação" data-actions><?php $rel = $l['rel']; $modeloId = $modelo['id']; $nucleoId = $n['id'] ?? null; $inicio = $periodo['inicio']; $pode = Relatorio::podePreencher((int) $modelo['projeto_id'], $n ? (int) $n['id'] : null); require __DIR__ . '/_abrir.php'; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></div>
<?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
