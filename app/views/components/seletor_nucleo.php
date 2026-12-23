<?php
// Troca de núcleo no fluxo operacional. Só aparece para quem atua em mais de um.
$_nucleos = Operacional::nucleos();
$_atual   = Operacional::nucleo();
if (count($_nucleos) > 1): ?>
<form method="GET" action="" class="card mb-4 seletor-nucleo">
  <div class="card-body" style="padding:.75rem 1.25rem">
    <label class="form-label" for="seletorNucleo">Núcleo</label>
    <select id="seletorNucleo" name="nucleo" class="form-control" onchange="this.form.submit()">
      <?php foreach ($_nucleos as $_n): ?>
        <option value="<?= $_n['id'] ?>" <?= $_n['id'] == $_atual['id'] ? 'selected' : '' ?>><?= Security::esc($_n['projeto'] . ' — ' . $_n['nome']) ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-outline btn-sm mt-2">Trocar</button></noscript>
  </div>
</form>
<?php endif; ?>
