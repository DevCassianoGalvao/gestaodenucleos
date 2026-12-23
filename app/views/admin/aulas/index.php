<?php
$pageTitle  = 'Aulas';
$activePage = 'aulas';

$aulas       = $data['aulas']       ?? [];
$professores = $data['professores'] ?? [];
$nucleos     = $data['nucleos']     ?? [];
$professorId = $data['professorId'] ?? 0;
$projetos    = $data['projetos'] ?? [];
$projetoId   = $data['projetoId'] ?? 0;
$nucleoId    = $data['nucleoId']    ?? 0;
$status      = $data['status']      ?? '';
$dataInicio  = $data['dataInicio']  ?? '';
$dataFim     = $data['dataFim']     ?? '';
$page        = $data['page']        ?? 1;
$total       = $data['total']       ?? 0;
$totalPages  = $data['totalPages']  ?? 1;

$temFiltro = ($data['projetoId'] ?? 0) || $professorId || $nucleoId || $status || $dataInicio || $dataFim;

$statusLabel = [
    'prevista'                => ['Prevista',              'badge-azul'],
    'realizada'               => ['Realizada',              'badge-verde'],
    'justificativa_pendente'  => ['Justificativa pendente', 'badge-vermelho'],
    'justificada'             => ['Justificada',             'badge-amarelo'],
    'cancelada'                => ['Cancelada',               'badge-cinza'],
];

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Aulas</h1>
    <p class="page-desc"><?= $total ?> aula<?= $total !== 1 ? 's' : '' ?> no período</p>
  </div>
</div>

<!-- Filtros -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form flex-wrap gap-3">
      <select name="professor_id" class="form-control" style="max-width:200px">
        <option value="">Todos os professores</option>
        <?php foreach ($professores as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $professorId == $p['id'] ? 'selected' : '' ?>><?= Security::esc($p['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (count($projetos) > 1): ?>
      <select name="projeto_id" class="form-control" style="max-width:200px" aria-label="Projeto">
        <option value="">Todos os projetos</option>
        <?php foreach ($projetos as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $projetoId == $p['id'] ? 'selected' : '' ?>><?= Security::esc($p['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
      <select name="nucleo_id" class="form-control" style="max-width:200px">
        <option value="">Todas as turmas</option>
        <?php foreach ($nucleos as $n): ?>
          <option value="<?= $n['id'] ?>" <?= $nucleoId == $n['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-control" style="max-width:190px">
        <option value="">Todas as situações</option>
        <?php foreach ($statusLabel as $key => $sl): ?>
          <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $sl[0] ?></option>
        <?php endforeach; ?>
      </select>
      <label class="campo-data"><span>De</span><input type="date" name="data_inicio" value="<?= Security::esc($dataInicio) ?>" class="form-control"></label>
      <label class="campo-data"><span>Até</span><input type="date" name="data_fim" value="<?= Security::esc($dataFim) ?>" class="form-control"></label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
      <?php if ($temFiltro): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/aulas" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Tabela -->
<div class="card">
  <?php if (empty($aulas)): ?>
    <div class="empty-state">
      <?= Icone::svg('calendar-check') ?>
      <p>Nenhuma aula encontrada para os filtros selecionados.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Data</th>
            <th>Professor</th>
            <th>Turma / Projeto</th>
            <th>Horário previsto</th>
            <th>Status</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($aulas as $a): [$label, $badge] = $statusLabel[$a['status']] ?? [$a['status'], 'badge-cinza']; ?>
          <tr>
            <td data-label="Data" data-primary><?= date('d/m/Y', strtotime($a['data'])) ?></td>
            <td data-label="Professor"><?= Security::esc($a['professor_nome']) ?></td>
            <td data-label="Turma / Projeto"><?= Security::esc($a['projeto_nome'] . ' — ' . $a['nucleo_nome']) ?></td>
            <td data-label="Horário previsto"><?= substr($a['horario_inicio'], 0, 5) ?> às <?= substr($a['horario_fim'], 0, 5) ?></td>
            <td data-label="Status">
              <span class="badge <?= $badge ?>"><?= $label ?></span>
              <?php if ($a['status'] === 'justificada' && $a['justificativa_motivo']): ?>
                <div class="text-xs text-muted mt-1 estreito"><?= Security::esc($a['justificativa_motivo']) ?></div>
              <?php elseif ($a['status'] === 'cancelada' && $a['motivo_cancelamento']): ?>
                <div class="text-xs text-muted mt-1 estreito">
                  <?= Security::esc($a['motivo_cancelamento']) ?> — <?= Security::esc($a['cancelado_por_nome'] ?? '') ?>
                </div>
              <?php endif; ?>
            </td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <?php if ($a['status'] === 'prevista'): ?>
                  <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/aulas/<?= $a['id'] ?>/cancelar" class="form-cancelar-aula inline">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="motivo_cancelamento" class="motivo-cancelamento-input">
                    <button type="submit" class="btn btn-outline btn-sm tom-erro">
                      <?= Icone::svg('x-circle') ?>
                      Cancelar aula
                    </button>
                  </form>
                <?php elseif ($a['status'] === 'realizada' && $a['chamada_id']): ?>
                  <a href="<?= Security::esc(APP_URL) ?>/admin/chamadas/<?= $a['chamada_id'] ?>" class="btn btn-outline btn-sm">
                    <?= Icone::svg('clipboard-text') ?>
                    Ver chamada
                  </a>
                <?php else: ?>
                  <span class="text-sm text-muted">—</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <span class="text-sm text-muted">Página <?= $page ?> de <?= $totalPages ?></span>
      <div class="acoes">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?page=<?= $i ?>&professor_id=<?= $professorId ?>&projeto_id=<?= $projetoId ?>&nucleo_id=<?= $nucleoId ?>&status=<?= $status ?>&data_inicio=<?= $dataInicio ?>&data_fim=<?= $dataFim ?>"
             class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<dialog class="janela" id="janelaCancelar" aria-labelledby="cancelarTitulo">
  <form method="dialog">
    <h2 id="cancelarTitulo">Cancelar esta aula?</h2>
    <p class="text-muted mb-3">Ela deixa de cobrar chamada do professor. O motivo fica registrado.</p>
    <label class="form-label" for="motivoCancelar">Motivo</label>
    <textarea id="motivoCancelar" class="form-control" rows="2" maxlength="255" required placeholder="Ex.: feriado municipal"></textarea>
    <div class="janela-acoes"><button type="button" class="btn btn-outline" data-fechar>Voltar</button><button type="submit" class="btn btn-perigo">Cancelar aula</button></div>
  </form>
</dialog>
<script>
(function () {
  var janela = document.getElementById('janelaCancelar'), motivo = document.getElementById('motivoCancelar'), alvo = null;
  document.querySelectorAll('.form-cancelar-aula').forEach(function (form) {
    form.addEventListener('submit', function (e) { e.preventDefault(); alvo = form; motivo.value = ''; janela.showModal(); motivo.focus(); });
  });
  janela.firstElementChild.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!motivo.value.trim()) return;
    alvo.querySelector('.motivo-cancelamento-input').value = motivo.value.trim();
    alvo.submit();
  });
})();
</script>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
