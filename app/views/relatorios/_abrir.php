<?php /** Botão que abre ou começa um relatório. Espera $rel, $modeloId, $nucleoId, $inicio, $pode. */ ?>
<?php if ($rel): ?>
  <a href="<?= Security::esc(APP_URL) ?>/relatorios/<?= $rel['id'] ?>" class="btn btn-sm <?= in_array($rel['status'], ['rascunho', 'devolvido'], true) && $pode ? 'btn-primary' : 'btn-outline' ?>"><?= in_array($rel['status'], ['rascunho', 'devolvido'], true) && $pode ? 'Continuar' : 'Abrir' ?></a>
<?php elseif ($pode): ?>
  <form method="POST" action="<?= Security::esc(APP_URL) ?>/relatorios/abrir" style="display:inline">
    <?= Security::csrfField() ?>
    <input type="hidden" name="modelo_id" value="<?= $modeloId ?>">
    <input type="hidden" name="nucleo_id" value="<?= (int) $nucleoId ?>">
    <input type="hidden" name="periodo" value="<?= Security::esc($inicio) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Começar</button>
  </form>
<?php endif; ?>
