<?php
$pageTitle  = 'Relatório de Inscritos';
$activePage = 'relatorios';

$linhas     = $data['linhas']     ?? [];
$totalGeral = $data['totalGeral'] ?? 0;

// Agrupa por instituto pra exibir de forma hierárquica
$porInstituto = [];
foreach ($linhas as $l) {
    $porInstituto[$l['instituto_id']]['nome']  = $l['instituto_nome'];
    $porInstituto[$l['instituto_id']]['itens'][] = $l;
}

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/relatorios" class="voltar"><?= Icone::svg('arrow-left') ?> Consultas</a>
    <h1 class="page-title">Inscritos</h1>
    <p class="page-desc"><?= $totalGeral ?> aluno<?= $totalGeral !== 1 ? 's' : '' ?> ativo<?= $totalGeral !== 1 ? 's' : '' ?> no seu escopo</p>
  </div>
  <a href="<?= Security::esc(APP_URL) ?>/admin/exportacao" class="btn btn-outline">
    <?= Icone::svg('download-simple') ?>
    Exportar lista completa
  </a>
</div>

<?php if (empty($porInstituto)): ?>
  <div class="card"><div class="empty-state"><p>Nenhum dado no seu escopo.</p></div></div>
<?php else: ?>
  <?php foreach ($porInstituto as $inst): ?>
    <div class="card mb-4">
      <div class="card-header"><span class="forte"><?= Security::esc($inst['nome']) ?></span></div>
      <div class="table-wrap">
        <table class="responsive-table">
          <thead><tr><th>Projeto</th><th>Núcleo</th><th class="ta-r">Inscritos</th></tr></thead>
          <tbody>
            <?php $subtotal = 0; foreach ($inst['itens'] as $it): $subtotal += $it['total_inscritos']; ?>
              <tr>
                <td data-label="Projeto" data-primary><?= Security::esc($it['projeto_nome']) ?></td>
                <td data-label="Núcleo"><?= Security::esc($it['nucleo_nome']) ?></td>
                <td class="ta-r forte" data-label="Inscritos"><?= $it['total_inscritos'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td class="ta-r forte" colspan="2">Subtotal</td><td class="ta-r forte"><?= $subtotal ?></td></tr>
          </tfoot>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
