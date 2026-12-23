<?php
$pageTitle  = 'Relatório de Frequência';
$activePage = 'relatorios';

$linhas     = $data['linhas']     ?? [];
$nucleos    = $data['nucleos']    ?? [];
$nucleoId   = $data['nucleoId']   ?? 0;
$dataInicio = $data['dataInicio'] ?? '';
$dataFim    = $data['dataFim']    ?? '';

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/relatorios" class="voltar"><?= Icone::svg('arrow-left') ?> Consultas</a>
    <h1 class="page-title">Frequência</h1>
    <p class="page-desc"><?= count($linhas) ?> aluno<?= count($linhas) !== 1 ? 's' : '' ?> no período</p>
  </div>
  <a href="?<?= Security::esc(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="btn btn-outline">
    <?= Icone::svg('download-simple') ?>
    Baixar planilha
  </a>
</div>

<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <select name="nucleo_id" class="form-control" style="max-width:240px">
        <option value="">Todos os núcleos</option>
        <?php foreach ($nucleos as $n): ?>
          <option value="<?= $n['id'] ?>" <?= $nucleoId == $n['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="campo-data"><span>De</span><input type="date" name="data_inicio" value="<?= Security::esc($dataInicio) ?>" class="form-control"></label>
      <label class="campo-data"><span>Até</span><input type="date" name="data_fim" value="<?= Security::esc($dataFim) ?>" class="form-control"></label>
      <button type="submit" class="btn btn-outline">Filtrar</button>
    </form>
  </div>
</div>

<div class="card">
  <?php if (empty($linhas)): ?>
    <div class="empty-state">
      <?= Icone::svg('list-checks') ?>
      <p>Nenhum registro de frequência no período selecionado.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr><th>Aluno</th><th>Núcleo</th><th>Projeto</th><th class="ta-c">Chamadas</th><th class="ta-c">Presenças</th><th class="ta-c">% Frequência</th></tr>
        </thead>
        <tbody>
          <?php foreach ($linhas as $l): $pct = (int) $l['pct_frequencia']; ?>
          <tr>
            <td data-label="Aluno" data-primary><?= Security::esc($l['aluno_nome']) ?></td>
            <td data-label="Núcleo"><?= Security::esc($l['nucleo_nome']) ?></td>
            <td data-label="Projeto"><?= Security::esc($l['projeto_nome']) ?></td>
            <td class="ta-c" data-label="Chamadas"><?= (int) $l['total_chamadas'] ?></td>
            <td class="ta-c" data-label="Presenças"><?= (int) $l['total_presencas'] ?></td>
            <td class="ta-c" data-label="% Frequência">
              <span class="badge <?= $pct >= 75 ? 'badge-verde' : ($pct >= 50 ? 'badge-amarelo' : 'badge-vermelho') ?>"><?= $pct ?>%</span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
