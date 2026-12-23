<?php
$isEdit    = isset($aluno) && $aluno !== null;
$pageTitle = $isEdit ? 'Editar aluno' : 'Novo aluno';
$activePage = 'alunos';

$errors  = $errors  ?? [];
$oldData = $oldData ?? [];

$v = fn(string $key, mixed $default = '') => Security::esc(
    $oldData[$key] ?? ($aluno[$key] ?? $default)
);

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/professor/alunos" class="voltar"><?= Icone::svg('arrow-left') ?> Alunos</a>
    <h1 class="page-title"><?= $isEdit ? 'Editar aluno' : 'Cadastrar aluno' ?></h1>
    <p class="page-desc"><?= $isEdit ? 'Atualize os dados do aluno' : 'Preencha os dados para cadastrar um novo aluno' ?></p>
  </div>
</div>

<?php if (!$isEdit && $vagas['livres'] !== null): $_cheio = $vagas['livres'] <= $vagas['espera']; ?>
<div class="alert alert-<?= $_cheio ? 'warning' : 'info' ?> mb-4"><?= Icone::svg($_cheio ? 'warning' : 'info') ?><span><?= $_cheio
  ? "Não há vaga livre neste núcleo ({$vagas['ativos']} de {$vagas['vagas']} ocupadas" . ($vagas['espera'] ? ', ' . $vagas['espera'] . ' na espera' : '') . '). O cadastro vai para a lista de espera.'
  : Texto::qtd($vagas['livres'], 'vaga livre', 'vagas livres') . " de {$vagas['vagas']}." ?></span></div>
<?php endif; ?>

<div>
  <form method="POST"
        action="<?= Security::esc(APP_URL) ?>/professor/alunos/<?= $isEdit ? $aluno['id'] . '/editar' : 'novo' ?>"
        enctype="multipart/form-data" novalidate>
    <?= Security::csrfField() ?>
    <input type="hidden" name="nucleo_id" value="<?= (int) Operacional::nucleo()['id'] ?>">

    <!-- Dados pessoais -->
    <div class="card mb-4">
      <div class="card-header"><h2 class="card-title">Dados pessoais</h2></div>
      <div class="card-body">

        <!-- Foto -->
        <div class="form-group flex items-center gap-4 mb-6">
          <div class="foto-preview" id="fotoPreview">
            <?php if ($isEdit && $aluno['foto']): ?>
              <img class="preenche" id="fotoImg" src="<?= Security::esc(APP_URL . '/uploads/' . $aluno['foto']) ?>"
                   alt="">
            <?php else: ?>
              <span id="fotoIcon"><?= Icone::svg('user') ?></span>
            <?php endif; ?>
          </div>
          <div>
            <label class="form-label">Foto do aluno</label>
            <input type="file" name="foto" id="foto" accept="image/*" class="form-control">
            <div class="form-hint">Uma foto do rosto, até 5 MB.</div>
            <?php if (!empty($errors['foto'])): ?>
              <div class="form-error"><?= Security::esc($errors['foto']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="nome">Nome completo <span class="req">*</span></label>
          <input type="text" id="nome" name="nome" class="form-control <?= !empty($errors['nome']) ? 'is-invalid' : '' ?>"
                 value="<?= $v('nome') ?>" required autocomplete="name">
          <?php if (!empty($errors['nome'])): ?>
            <div class="form-error"><?= Security::esc($errors['nome']) ?></div>
          <?php endif; ?>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="data_nascimento">Data de nascimento</label>
            <input type="date" id="data_nascimento" name="data_nascimento" class="form-control"
                   value="<?= $v('data_nascimento') ?>">
            <?php if (!empty($errors['data_nascimento'])): ?>
              <div class="form-error"><?= Security::esc($errors['data_nascimento']) ?></div>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                   value="<?= $v('email') ?>" autocomplete="email">
            <div class="form-hint">Opcional</div>
            <?php if (!empty($errors['email'])): ?>
              <div class="form-error"><?= Security::esc($errors['email']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="telefone">Telefone</label>
            <input type="tel" id="telefone" name="telefone" class="form-control"
                   value="<?= $v('telefone') ?>" placeholder="(21) 99999-9999">
          </div>
          <div class="form-group">
            <label class="form-label" for="whatsapp">WhatsApp</label>
            <input type="tel" id="whatsapp" name="whatsapp" class="form-control"
                   value="<?= $v('whatsapp') ?>" placeholder="(21) 99999-9999">
          </div>
        </div>

      </div>
    </div>

    <?php require ROOT_PATH . '/app/views/components/ficha_campos.php'; ?>

    <!-- Endereço -->
    <div class="card mb-6">
      <div class="card-header"><h2 class="card-title">Endereço</h2></div>
      <div class="card-body">

        <div class="form-group">
          <label class="form-label" for="endereco_completo">Endereço completo</label>
          <input type="text" id="endereco_completo" name="endereco_completo" class="form-control"
                 value="<?= $v('endereco_completo') ?>"
                 placeholder="Rua, número, complemento, bairro">
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="cidade">Cidade</label>
            <input type="text" id="cidade" name="cidade" class="form-control"
                   value="<?= $v('cidade') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="cep">CEP</label>
            <input type="text" id="cep" name="cep" class="form-control"
                   value="<?= $v('cep') ?>" placeholder="00000-000" maxlength="9">
          </div>
        </div>

      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">
        <?= Icone::svg('floppy-disk') ?>
        <?= $isEdit ? 'Salvar alterações' : 'Cadastrar aluno' ?>
      </button>
      <a href="<?= Security::esc(APP_URL) ?>/professor/alunos" class="btn btn-outline">Cancelar</a>
    </div>

  </form>
</div>

<script>
document.getElementById('foto').addEventListener('change', function () {
  var file = this.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function (e) {
    var preview = document.getElementById('fotoPreview');
    var icon    = document.getElementById('fotoIcon');
    var img     = document.getElementById('fotoImg');
    if (!img) {
      img = document.createElement('img');
      img.id    = 'fotoImg';
      img.style = 'width:100%;height:100%;object-fit:cover';
      if (icon) icon.remove();
      preview.appendChild(img);
    }
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
});
</script>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
