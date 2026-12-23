<?php
$pageTitle  = 'Chamada';
$activePage = 'aulas';

$chamada      = $data['chamada']      ?? [];
$presencas    = $data['presencas']    ?? [];
$historico    = $data['historico']    ?? [];
$podeCorrigir = $data['podeCorrigir'] ?? false;

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/aulas" class="voltar"><?= Icone::svg('arrow-left') ?> Aulas</a>
    <h1 class="page-title">Chamada de <?= date('d/m/Y', strtotime($chamada['data_aula'])) ?></h1>
    <p class="page-desc">
      <?= Security::esc($chamada['projeto_nome'] . ' — ' . $chamada['nucleo_nome']) ?> · <?= Security::esc($chamada['professor_nome']) ?><?= $chamada['registrado_por_nome'] ? ' · lançada por ' . Security::esc($chamada['registrado_por_nome']) : '' ?>
      <?php if ($chamada['registrado_retroativamente']): ?>
        <span class="badge badge-amarelo">Lançamento retroativo</span>
      <?php endif; ?>
    </p>
  </div>
</div>

<div class="card mb-6">
  <div class="table-wrap">
    <table class="responsive-table">
      <thead>
        <tr>
          <th>Aluno</th>
          <th class="ta-c">Presença</th>
          <?php if ($podeCorrigir): ?><th class="ta-r">Corrigir</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($presencas as $p): ?>
        <tr>
          <td data-label="Aluno" data-primary>
            <div class="flex items-center gap-3">
              <?php if ($p['aluno_foto']): ?>
                <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $p['aluno_foto']) ?>" alt="" width="28" height="28">
              <?php else: ?>
                <div class="avatar avatar-sm"><?= Security::esc(mb_substr($p['aluno_nome'], 0, 1)) ?></div>
              <?php endif; ?>
              <?= Security::esc($p['aluno_nome']) ?>
            </div>
          </td>
          <td class="ta-c" data-label="Presença">
            <span class="badge <?= $p['presente'] ? 'badge-verde' : 'badge-vermelho' ?>"><?= $p['presente'] ? 'Presente' : 'Ausente' ?></span>
          </td>
          <?php if ($podeCorrigir): ?>
          <td class="ta-r" data-label="Corrigir" data-actions>
            <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/chamadas/<?= $chamada['id'] ?>/corrigir">
              <?= Security::csrfField() ?>
              <input type="hidden" name="aluno_id" value="<?= $p['aluno_id'] ?>">
              <input type="hidden" name="presente" value="<?= $p['presente'] ? 0 : 1 ?>">
              <button type="submit" class="btn btn-outline btn-sm"
                data-confirm="Marcar <?= Security::esc($p['aluno_nome']) ?> como <?= $p['presente'] ? 'ausente' : 'presente' ?>?">
                Marcar <?= $p['presente'] ? 'ausente' : 'presente' ?>
              </button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($historico): ?>
<div class="card">
  <div class="card-header"><h2 class="card-title">Histórico de correções</h2></div>
  <div class="table-wrap">
    <table class="responsive-table">
      <thead><tr><th>Aluno</th><th>De</th><th>Para</th><th>Por</th><th>Quando</th></tr></thead>
      <tbody>
        <?php foreach ($historico as $h): ?>
        <tr>
          <td data-label="Aluno" data-primary><?= Security::esc($h['aluno_nome']) ?></td>
          <td data-label="De"><span class="badge <?= $h['presente_anterior'] ? 'badge-verde' : 'badge-vermelho' ?>"><?= $h['presente_anterior'] ? 'Presente' : 'Ausente' ?></span></td>
          <td data-label="Para"><span class="badge <?= $h['presente_novo'] ? 'badge-verde' : 'badge-vermelho' ?>"><?= $h['presente_novo'] ? 'Presente' : 'Ausente' ?></span></td>
          <td data-label="Por"><?= Security::esc($h['alterado_por_nome']) ?></td>
          <td data-label="Quando" class="text-sm text-muted"><?= date('d/m/Y H:i', strtotime($h['criado_em'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
