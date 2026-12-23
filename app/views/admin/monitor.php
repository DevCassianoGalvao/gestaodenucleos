<?php
$pageTitle   = 'Atividade dos professores';
$activePage  = 'monitor';

$professores = $data['professores'] ?? [];
$q           = $data['q']          ?? '';
$page        = $data['page']       ?? 1;
$totalProf   = $data['totalProf']  ?? 0;
$ativos7d    = $data['ativos7d']   ?? 0;
$inativos14d = $data['inativos14d']?? 0;
$institutos  = $data['institutos'] ?? [];
$projetos    = $data['projetos']   ?? [];
$nucleos     = $data['nucleos']    ?? [];
$institutoId = $data['institutoId']?? 0;
$projetoId   = $data['projetoId']  ?? 0;
$nucleoId    = $data['nucleoId']   ?? 0;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Atividade dos professores</h1>
    <p class="page-desc">Acompanhe a atividade de chamadas por professor</p>
  </div>
</div>

<!-- Summary cards -->
<div class="grid grid-3 mb-6">
  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('users') ?>Total de professores</div>
    <div class="stat-value"><?= $totalProf ?></div>
    <div class="text-sm text-muted">em todos os núcleos</div>
  </div>
  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('check-circle') ?>Ativos (últimos 7 dias)</div>
    <div class="stat-value"><?= $ativos7d ?></div>
    <div class="text-sm text-muted">registraram chamada</div>
  </div>
  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('warning-circle') ?>Inativos (+14 dias)</div>
    <div class="stat-value<?= $inativos14d > 0 ? ' tom-erro' : '' ?>">
      <?= $inativos14d ?>
    </div>
    <div class="text-sm text-muted">sem registrar chamada</div>
  </div>
</div>

<!-- Search -->
<div class="filtros">
  <div>
    <form method="GET" action="" class="search-form">
      <input type="search" name="q" value="<?= Security::esc($q) ?>"
             placeholder="Buscar por professor ou núcleo…"
             class="form-control" style="max-width:280px">
      <select name="instituto_id" class="form-control" style="max-width:190px">
        <option value="">Todos os institutos</option>
        <?php foreach ($institutos as $i): ?>
          <option value="<?= $i['id'] ?>" <?= $institutoId == $i['id'] ? 'selected' : '' ?>><?= Security::esc($i['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="projeto_id" class="form-control" style="max-width:190px">
        <option value="">Todos os projetos</option>
        <?php foreach ($projetos as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $projetoId == $p['id'] ? 'selected' : '' ?>><?= Security::esc($p['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="nucleo_id" class="form-control" style="max-width:190px">
        <option value="">Todos os núcleos</option>
        <?php foreach ($nucleos as $n): ?>
          <option value="<?= $n['id'] ?>" <?= $nucleoId == $n['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline">Buscar</button>
      <?php if ($q || $institutoId || $projetoId || $nucleoId): ?>
        <a href="<?= Security::esc(APP_URL) ?>/admin/monitor" class="btn btn-outline">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <?php if (empty($professores)): ?>
    <div class="empty-state">
      <?= Icone::svg('pulse') ?>
      <p>Nenhum professor encontrado.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Professor</th>
            <th>Núcleo / Município</th>
            <th class="ta-c">Chamadas este mês</th>
            <th>Última chamada</th>
            <th>Dias sem chamada</th>
            <th class="ta-c">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($professores as $prof):
            $dias  = $prof['dias_sem_chamada'];
            if ($dias === null) {
                $statusClass = 'badge-cinza';
                $statusLabel = 'Sem chamadas';
                $alertClass  = 'vermelho';
            } elseif ($dias <= 7) {
                $statusClass = 'badge-verde';
                $statusLabel = 'Ativo';
                $alertClass  = '';
            } elseif ($dias <= 14) {
                $statusClass = 'badge-amarelo';
                $statusLabel = 'Atenção';
                $alertClass  = 'amarelo';
            } else {
                $statusClass = 'badge-vermelho';
                $statusLabel = 'Inativo';
                $alertClass  = 'vermelho';
            }
          ?>
          <tr>
            <td data-label="Professor" data-primary>
              <div class="flex items-center gap-3">
                <?php if ($prof['foto']): ?>
                  <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $prof['foto']) ?>" alt="" width="36" height="36"
                       loading="lazy">
                <?php else: ?>
                  <div class="avatar">
                    <?= Security::esc(mb_substr($prof['nome'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div class="forte"><?= Security::esc($prof['nome']) ?></div>
                  <div class="text-xs text-muted"><?= Security::esc($prof['email']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Núcleo / Município">
              <div class="text-sm"><?= Security::esc($prof['nucleo']) ?></div>
              <div class="text-xs text-muted"><?= Security::esc($prof['municipio']) ?></div>
            </td>
            <td class="ta-c" data-label="Chamadas este mês">
              <span class="forte text-lg"><?= (int) $prof['chamadas_mes'] ?></span>
            </td>
            <td data-label="Última chamada">
              <?= $prof['ultima_chamada'] ? date('d/m/Y', strtotime($prof['ultima_chamada'])) : '—' ?>
            </td>
            <td data-label="Dias sem chamada">
              <?php if ($dias !== null): ?>
                <span class="forte<?= $alertClass ? ' tom-erro' : '' ?>">
                  <?= $dias ?> dia<?= $dias != 1 ? 's' : '' ?>
                </span>
              <?php else: ?>
                —
              <?php endif; ?>
            </td>
            <td class="ta-c" data-label="Status">
              <span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span>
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
