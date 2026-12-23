<?php
$pageTitle  = 'Feriados';
$activePage = 'feriados';
$url  = Security::esc(APP_URL);
$dias = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
$quando = fn(string $d) => date('d/m/Y', strtotime($d)) . ', ' . $dias[(int) date('w', strtotime($d))];
$err = function (string $k) use ($errors): void { if (isset($errors[$k])) echo '<div class="form-error">' . Security::esc($errors[$k]) . '</div>'; };
ob_start();
?>
<div class="page-header"><h1 class="page-title">Feriados</h1><p class="page-desc">Cancela de uma vez as aulas do dia. Ninguém precisa justificar.</p></div>

<?php if ($destinos): ?>
<form method="POST" action="<?= $url ?>/admin/feriados" class="card mb-6"><div class="card-header"><h2 class="card-title">Marcar dia sem aula</h2></div><div class="card-body"><?= Security::csrfField() ?>
  <div class="form-group"><label class="form-label" for="destino">Quem não terá aula</label><select id="destino" name="destino" class="form-control" required><?php foreach ($destinos as $k => $r): ?><option value="<?= $k ?>" <?= ($antigo['destino'] ?? null) === (string) $k ? 'selected' : '' ?>><?= Security::esc($r) ?></option><?php endforeach; ?></select><?php $err('destino'); ?></div>
  <?php if ($nacionais): ?>
  <fieldset class="form-group"><legend class="form-label">Feriados nacionais dos próximos 12 meses</legend>
    <p class="form-hint mb-2">Marque os que não terão aula. Carnaval e Corpus Christi só são feriado em algumas cidades.</p>
    <div class="lista-marcar"><?php foreach ($nacionais as $d => $n): ?><label><input type="checkbox" name="nacionais[]" value="<?= $d ?>" <?= in_array($d, (array) ($antigo['nacionais'] ?? []), true) ? 'checked' : '' ?>><span><b><?= Security::esc($n) ?></b><small><?= $quando($d) ?></small></span></label><?php endforeach; ?></div>
  </fieldset>
  <?php endif; ?>
  <p class="form-secao">Outro dia sem aula</p>
  <div class="grid-2">
    <div class="form-group"><label class="form-label" for="data">Data</label><input type="date" id="data" name="data" class="form-control" value="<?= Security::esc($antigo['data'] ?? '') ?>"><?php $err('data'); ?></div>
    <div class="form-group"><label class="form-label" for="nome">Motivo</label><input id="nome" name="nome" class="form-control" maxlength="120" value="<?= Security::esc($antigo['nome'] ?? '') ?>" placeholder="Ex: Aniversário da cidade"><?php $err('nome'); ?></div>
  </div>
  <button class="btn btn-primary" data-confirm="Cancelar as aulas dos dias escolhidos?">Cancelar as aulas</button>
</div></form>
<?php endif; ?>

<div class="card"><div class="card-header"><h2 class="card-title">Dias sem aula</h2></div>
<?php if (!$feriados): ?><div class="empty-state"><?= Icone::svg('calendar-x') ?><p>Nenhum feriado marcado.</p></div><?php else: ?>
  <div class="card-body corpo-lista"><?php foreach ($feriados as $f): ?>
    <div class="linha-item"><div><div class="forte"><?= Security::esc($f['nome']) ?></div>
      <div class="text-sm text-muted"><?= $quando($f['data']) ?> · <?= Security::esc($f['nucleo'] ? 'Núcleo ' . $f['nucleo'] : ($f['projeto'] ? 'Projeto ' . $f['projeto'] : 'Todos os núcleos')) ?><?= $f['aulas'] ? ' · ' . Texto::qtd((int) $f['aulas'], 'aula cancelada', 'aulas canceladas') : '' ?></div></div>
      <?php if (AvisosController::podeApagar($f, $destinos)): $volta = $f['data'] >= date('Y-m-d'); ?><form method="POST" action="<?= $url ?>/admin/feriados/<?= $f['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="<?= $volta ? 'Retirar o feriado? As aulas desse dia voltam para o cronograma.' : 'Retirar o feriado da lista? As aulas desse dia continuam canceladas, porque a data já passou.' ?>">Retirar</button></form><?php endif; ?></div>
  <?php endforeach; ?></div>
<?php endif; ?></div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
