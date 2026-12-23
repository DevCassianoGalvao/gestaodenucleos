<?php
$pageTitle = $pesquisa['titulo'];
ob_start();
?>
<div class="public-header"><h1><?= Security::esc($pesquisa['titulo']) ?></h1><p><?= Security::esc($pesquisa['projeto']) ?></p></div>
<div class="public-body">
<?php if ($enviada): ?>
  <div class="alert alert-success">Resposta enviada. Obrigado por participar.</div>
  <?php if ($pesquisa['status'] === 'aberta'): ?><a class="btn btn-outline btn-full mt-4" href="<?= Security::esc(APP_URL . '/pesquisa/' . $pesquisa['token']) ?>">Responder por outra pessoa</a><?php endif; ?>
<?php elseif ($pesquisa['status'] !== 'aberta'): ?>
  <p>Esta pesquisa foi encerrada.</p>
<?php else: ?>
  <?php if ($erro): ?><div class="alert alert-error mb-4" role="alert"><?= Security::esc($erro) ?></div><?php endif; ?>
  <p class="text-sm text-muted">Não pedimos seu nome. Dê uma nota de 1 (ruim) a 5 (ótimo).</p>
  <form method="POST" action="<?= Security::esc(APP_URL . '/pesquisa/' . $pesquisa['token']) ?>"><?= Security::csrfField() ?>
    <div class="form-group"><label class="form-label" for="nu">Seu núcleo</label><select id="nu" name="nucleo_id" class="form-control" required><option value="">Selecione</option><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= ($old['nucleo_id'] ?? '') == $n['id'] ? 'selected' : '' ?>><?= Security::esc($n['nome']) ?></option><?php endforeach; ?></select></div>
    <?php foreach ($perguntas as $i => $p): ?><fieldset class="form-group" style="border:0;padding:0;margin-inline:0"><legend class="form-label"><?= Security::esc($p) ?></legend>
      <div class="flex gap-2"><?php for ($k = 1; $k <= 5; $k++): ?><label style="flex:1;text-align:center;padding:.625rem 0;border:1px solid var(--cinza-borda);border-radius:var(--radius-sm)"><input type="radio" name="nota[<?= $i ?>]" value="<?= $k ?>" required <?= ($old['nota'][$i] ?? '') == $k ? 'checked' : '' ?>><br><?= $k ?></label><?php endfor; ?></div></fieldset><?php endforeach; ?>
    <div class="form-group"><label class="form-label" for="cm">Comentário (opcional)</label><textarea id="cm" name="comentario" rows="3" maxlength="1000" class="form-control"><?= Security::esc($old['comentario'] ?? '') ?></textarea></div>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><input name="site" tabindex="-1" autocomplete="off" aria-label="Não preencher"></div>
    <button class="btn btn-primary btn-full" type="submit">Enviar resposta</button>
  </form>
<?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/public.php';
