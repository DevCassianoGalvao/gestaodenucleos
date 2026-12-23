<?php
$isEdit    = !empty($projeto['id']);
$pageTitle = $isEdit ? 'Editar projeto' : 'Novo projeto';
$activePage= 'projetos';

$errors  = $errors  ?? [];
$oldData = $oldData ?? [];

$val = fn(string $field) => Security::esc($oldData[$field] ?? $projeto[$field] ?? '');

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="voltar"><?= Icone::svg('arrow-left') ?> Projetos</a>
    <h1 class="page-title"><?= $isEdit ? 'Editar projeto' : 'Novo projeto' ?></h1>
    <p class="page-desc"><?= $isEdit ? 'Atualize os dados do projeto' : 'Preencha os dados para criar um novo projeto' ?></p>
  </div>
</div>

<div class="card narrow-card">
  <div class="card-body">
    <form
      method="POST"
      action="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $isEdit ? $projeto['id'] . '/editar' : 'novo' ?>"
      enctype="multipart/form-data"
      novalidate
    >
      <?= Security::csrfField() ?>

      <div class="form-group">
        <label class="form-label" for="instituto_id">Instituto <span class="req">*</span></label>
        <select id="instituto_id" name="instituto_id" class="form-control <?= isset($errors['instituto_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">Selecione…</option>
          <?php foreach (($institutos ?? []) as $inst): ?>
            <option value="<?= $inst['id'] ?>" <?= (int) ($oldData['instituto_id'] ?? $projeto['instituto_id'] ?? 0) === (int) $inst['id'] ? 'selected' : '' ?>>
              <?= Security::esc($inst['nome']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['instituto_id'])): ?><div class="form-error"><?= Security::esc($errors['instituto_id']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="nome">Nome do projeto <span class="req">*</span></label>
        <input type="text" id="nome" name="nome" class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>"
               value="<?= $val('nome') ?>" maxlength="150" required>
        <?php if (isset($errors['nome'])): ?><div class="form-error"><?= Security::esc($errors['nome']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" class="form-control" rows="3" maxlength="1000"><?= $val('descricao') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="prazo_chamada_dias">Prazo para lançar a chamada (dias após a aula)</label>
        <input type="number" id="prazo_chamada_dias" name="prazo_chamada_dias" min="0" max="30" inputmode="numeric" style="max-width:140px"
               class="form-control <?= isset($errors['prazo_chamada_dias']) ? 'is-invalid' : '' ?>"
               value="<?= Security::esc($oldData['prazo_chamada_dias'] ?? $projeto['prazo_chamada_dias'] ?? 1) ?>">
        <div class="form-hint">0 = só até o fim do próprio dia. 1 = até o fim do dia seguinte. Depois do prazo, o professor precisa justificar a aula.</div>
        <?php if (isset($errors['prazo_chamada_dias'])): ?><div class="form-error"><?= Security::esc($errors['prazo_chamada_dias']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="logo">Logo do projeto</label>
        <?php if ($isEdit && !empty($projeto['logo'])): ?>
          <div class="mb-3">
            <img class="foto-quadrada" src="<?= Security::esc(APP_URL . '/uploads/' . $projeto['logo']) ?>"
                 alt="Logo atual" width="80" height="80">
            <div class="form-hint">Logo atual. Envie um novo arquivo para substituir.</div>
          </div>
        <?php endif; ?>
        <input type="file" id="logo" name="logo" class="form-control <?= isset($errors['logo']) ? 'is-invalid' : '' ?>"
               accept="image/jpeg,image/png,image/gif,image/webp">
        <div class="form-hint">JPEG, PNG, GIF ou WebP · máx. 5 MB · será redimensionado para 300×300 px</div>
        <?php if (isset($errors['logo'])): ?><div class="form-error"><?= Security::esc($errors['logo']) ?></div><?php endif; ?>
      </div>

      <hr class="divider">

      <div class="form-actions justify-end">
        <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary">
          <?= Icone::svg($isEdit ? 'floppy-disk' : 'plus') ?>
          <?= $isEdit ? 'Salvar alterações' : 'Criar projeto' ?>
        </button>
      </div>

    </form>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
