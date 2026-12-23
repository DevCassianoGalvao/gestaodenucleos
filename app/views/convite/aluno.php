<?php
$pageTitle = 'Cadastro — Aluno';

$convite = $convite ?? [];
$errors  = $errors  ?? [];
$oldData = $oldData ?? [];

$v = fn(string $key, mixed $d = '') => Security::esc($oldData[$key] ?? $d);

ob_start();
?>

<div class="public-header">
  <div class="public-header-logo">
    <?= Icone::svg('user-plus') ?>
  </div>
  <h1><?= Security::esc(APP_NAME) ?></h1>
  <p>Cadastro de aluno</p>
</div>

<div class="public-body">

  <div class="destino mb-5">
    <div class="text-sm text-muted">Inscrição para o núcleo:</div>
    <div class="forte"><?= Security::esc($convite['nucleo_nome'] ?? '') ?></div>
    <?php if (!empty($convite['projeto_nome'])): ?>
      <div class="text-sm text-muted"><?= Security::esc($convite['projeto_nome']) ?></div>
    <?php endif; ?>
  </div>

  <?php if ($vagas['livres'] !== null && $vagas['livres'] <= $vagas['espera']): ?>
  <div class="alert alert-warning mb-5"><?= Icone::svg('warning') ?><span>As vagas deste núcleo estão ocupadas. Faça o cadastro para entrar na lista de espera. Quando abrir vaga, o professor avisa.</span></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
  <div class="alert alert-error mb-5" role="alert"><?= Icone::svg('warning-circle') ?><span><?= Security::esc($errors['_geral'] ?? 'Confira os campos em vermelho e digite a senha de novo.') ?></span></div>
  <?php endif; ?>

  <form method="POST"
        action="<?= Security::esc(APP_URL) ?>/convite/aluno/<?= Security::esc($token ?? '') ?>"
        enctype="multipart/form-data" novalidate>
    <?= Security::csrfField() ?>

    <div class="form-group">
      <label class="form-label" for="nome">Nome completo do aluno <span class="req">*</span></label>
      <input type="text" id="nome" name="nome" class="form-control <?= !empty($errors['nome']) ? 'is-invalid' : '' ?>"
             value="<?= $v('nome') ?>" required autocomplete="name">
      <?php if (!empty($errors['nome'])): ?>
        <div class="form-error"><?= Security::esc($errors['nome']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="email">E-mail <span class="req">*</span></label>
      <input type="email" id="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
             value="<?= $v('email') ?>" required autocomplete="email">
      <?php if (!empty($errors['email'])): ?>
        <div class="form-error"><?= Security::esc($errors['email']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="senha">Senha <span class="req">*</span></label>
      <input type="password" id="senha" name="senha" class="form-control <?= !empty($errors['senha']) ? 'is-invalid' : '' ?>"
             required autocomplete="new-password" minlength="8">
      <div class="form-hint">Mínimo 8 caracteres</div>
      <?php if (!empty($errors['senha'])): ?>
        <div class="form-error"><?= Security::esc($errors['senha']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="senha_confirm">Confirmar senha <span class="req">*</span></label>
      <input type="password" id="senha_confirm" name="senha_confirm"
             class="form-control <?= !empty($errors['senha_confirm']) ? 'is-invalid' : '' ?>"
             required autocomplete="new-password">
      <?php if (!empty($errors['senha_confirm'])): ?>
        <div class="form-error"><?= Security::esc($errors['senha_confirm']) ?></div>
      <?php endif; ?>
    </div>

    <div class="grid-2">
      <div class="form-group">
        <label class="form-label" for="data_nascimento">Data de nascimento <span class="req">*</span></label>
        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control"
               value="<?= $v('data_nascimento') ?>" max="<?= date('Y-m-d') ?>" required>
        <?php if (!empty($errors['data_nascimento'])): ?><div class="form-error"><?= Security::esc($errors['data_nascimento']) ?></div><?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="telefone">Telefone / WhatsApp</label>
        <input type="tel" id="telefone" name="telefone" class="form-control"
               value="<?= $v('telefone') ?>" placeholder="(21) 99999-9999">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="foto">Foto (opcional)</label>
      <input type="file" id="foto" name="foto" class="form-control" accept="image/*">
      <div class="form-hint">JPG, PNG ou WebP — máx. 5MB</div>
      <?php if (!empty($errors['foto'])): ?>
        <div class="form-error"><?= Security::esc($errors['foto']) ?></div>
      <?php endif; ?>
    </div>

    <?php $_simples = true; $_exige = true; require ROOT_PATH . '/app/views/components/ficha_campos.php'; ?>

    <button type="submit" class="btn btn-primary btn-full mt-2">
      Fazer meu cadastro
    </button>

  </form>
</div>

<div class="public-footer">
  Link válido até <?= !empty($convite['expira_em']) ? date('d/m/Y \à\s H:i', strtotime($convite['expira_em'])) : '' ?>.
  Uso múltiplo — compartilhe com outros alunos.
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/public.php';
?>
