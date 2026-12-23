<?php
$pageTitle  = 'Meus dados';
$activePage = 'conta';
$val   = fn(string $c) => Security::esc($oldData[$c] ?? $conta[$c] ?? '');
$erro  = fn(string $c) => isset($errors[$c]) ? '<div class="form-error">' . Security::esc($errors[$c]) . '</div>' : '';
$inv   = fn(string $c) => isset($errors[$c]) ? ' is-invalid' : '';
$aluno = $conta['perfil'] === 'aluno';
ob_start();
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Meus dados</h1>
    <p class="page-desc">Seu nome, contato e foto no sistema</p>
  </div>
  <div class="page-actions">
    <a href="<?= Security::esc(APP_URL) ?>/senha" class="btn btn-outline"><?= Icone::svg('key') ?> Alterar senha</a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= Security::esc(APP_URL) ?>/conta" enctype="multipart/form-data" novalidate>
      <?= Security::csrfField() ?>
      <div class="form-group conta-foto">
        <?php if ($conta['foto']): ?>
          <img class="foto-redonda" src="<?= Security::esc(APP_URL . '/uploads/' . $conta['foto']) ?>" alt="Sua foto atual" width="72" height="72">
        <?php else: ?>
          <span class="avatar" aria-hidden="true"><?= Security::esc(mb_substr($conta['nome'], 0, 1)) ?></span>
        <?php endif; ?>
        <div>
          <label class="form-label" for="foto">Foto</label>
          <input type="file" id="foto" name="foto" class="form-control<?= $inv('foto') ?>" accept="image/jpeg,image/png,image/gif,image/webp">
          <?= $erro('foto') ?>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="nome">Nome completo</label>
          <input type="text" id="nome" name="nome" class="form-control<?= $inv('nome') ?>" value="<?= $val('nome') ?>" maxlength="150" autocomplete="name" <?= $aluno ? 'disabled' : 'required' ?>>
          <?php if ($aluno): ?><div class="form-hint">Nome errado? Peça ao professor para corrigir.</div><?php endif; ?>
          <?= $erro('nome') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="telefone">Telefone</label>
          <input type="tel" id="telefone" name="telefone" class="form-control<?= $inv('telefone') ?>" value="<?= $val('telefone') ?>" maxlength="20" autocomplete="tel" placeholder="(21) 99999-0000">
          <?= $erro('telefone') ?>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="email">E-mail</label>
          <input type="email" id="email" name="email" class="form-control<?= $inv('email') ?>" value="<?= $val('email') ?>" maxlength="180" autocomplete="email" data-atual="<?= Security::esc($conta['email']) ?>" required>
          <div class="form-hint">É com ele que você entra no sistema.</div>
          <?= $erro('email') ?>
        </div>
        <div class="form-group" id="campoSenhaAtual">
          <label class="form-label" for="senha_atual">Senha atual</label>
          <input type="password" id="senha_atual" name="senha_atual" class="form-control<?= $inv('senha_atual') ?>" autocomplete="current-password">
          <div class="form-hint">Só para confirmar a troca do e-mail.</div>
          <?= $erro('senha_atual') ?>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= Icone::svg('floppy-disk') ?> Salvar meus dados</button>
      </div>
    </form>
  </div>
</div>
<script>
// A senha só é pedida quando o e-mail muda.
(function () {
  var e = document.getElementById('email'), s = document.getElementById('campoSenhaAtual');
  function ver() { s.hidden = e.value.trim().toLowerCase() === e.dataset.atual.toLowerCase(); }
  e.addEventListener('input', ver); ver();
})();
</script>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
