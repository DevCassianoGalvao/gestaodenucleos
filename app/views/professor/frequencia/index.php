<?php
$pageTitle   = 'Frequência';
$activePage  = 'frequencia';

$chamadas   = $data['chamadas']   ?? [];
$page       = $data['page']       ?? 1;
$total      = $data['total']      ?? 0;
$totalPages = $data['totalPages'] ?? 1;

ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Frequência</h1>
    <p class="page-desc"><?= $total ?> chamada<?= $total !== 1 ? 's' : '' ?> registrada<?= $total !== 1 ? 's' : '' ?></p>
  </div>
  <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia/nova" class="btn btn-primary">
    <?= Icone::svg('calendar-check') ?>
    Registrar chamada
  </a>
</div>

<?php require ROOT_PATH . '/app/views/components/seletor_nucleo.php'; ?>

<div class="card">
  <?php if (empty($chamadas)): ?>
    <div class="empty-state">
      <?= Icone::svg('clipboard-text') ?>
      <p>Nenhuma chamada registrada ainda.</p>
      <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia/nova" class="btn btn-primary btn-sm mt-2">
        Registrar primeira chamada
      </a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr>
            <th>Data da aula</th>
            <th class="ta-c">Alunos</th>
            <th class="ta-c">Presentes</th>
            <th>Frequência</th>
            <th class="ta-r">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($chamadas as $c):
            $pct = (int) ($c['pct_presenca'] ?? 0);
            if ($pct >= 75)      $barClass = 'verde';
            elseif ($pct >= 50) $barClass = 'amarelo';
            else                 $barClass = 'vermelho';
          ?>
          <tr>
            <td data-label="Data da aula" data-primary>
              <div class="forte"><?= date('d/m/Y', strtotime($c['data_aula'])) ?></div>
              <div class="text-xs text-muted"><?= ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'][(int) date('w', strtotime($c['data_aula']))] ?><?= Operacional::ehMonitor() ? ' · ' . Security::esc($c['professor_nome']) : '' ?></div>
            </td>
            <td class="ta-c" data-label="Alunos"><?= (int) $c['total_alunos'] ?></td>
            <td class="ta-c" data-label="Presentes">
              <strong><?= (int) $c['total_presentes'] ?></strong>
            </td>
            <td data-label="Frequência">
              <div style="width:120px">
                <div class="flex justify-between mb-1">
                  <span class="text-xs text-muted"><?= $pct ?>%</span>
                </div>
                <div class="health-bar">
                  <div class="health-bar-fill <?= $barClass ?>" style="width:<?= $pct ?>%"></div>
                </div>
              </div>
            </td>
            <td class="ta-r" data-label="Ações" data-actions>
              <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia/<?= $c['id'] ?>"
                 class="btn btn-outline btn-sm">Ver detalhes</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination pagination-links">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>" class="page-item <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
