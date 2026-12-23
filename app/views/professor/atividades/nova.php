<?php
$pageTitle  = 'Registrar atividade';
$activePage = 'atividades';

$requisitos = $data['requisitos'] ?? [];
$chamadas    = $data['chamadas'] ?? [];
$nucleo      = $data['nucleo'];
$monitor     = $data['monitor'] ?? false;
$professores = $data['professores'] ?? [];
$dataHoje   = $data['dataHoje']   ?? date('Y-m-d');
$errors     = $_SESSION['form_errors'] ?? [];
$oldData    = $_SESSION['form_data']   ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_data']);

$chamadaSel = (int) ($oldData['chamada_id'] ?? $data['chamadaId'] ?? 0);

$val = fn(string $f) => Security::esc($oldData[$f] ?? '');

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/professor/atividades" class="voltar"><?= Icone::svg('arrow-left') ?> Atividades</a>
    <h1 class="page-title">Registrar atividade</h1>
    <p class="page-desc"><?= Security::esc($nucleo['nome']) ?></p>
  </div>
</div>

<?php if ($requisitos): ?>
<div class="card mb-4">
  <div class="card-header"><h2 class="card-title">Checklist do projeto</h2></div>
  <div class="card-body">
    <ul class="lista-simples">
      <?php foreach ($requisitos as $r): ?>
        <li class="text-sm"><?= Security::esc($r['nome']) ?><?= $r['obrigatorio'] ? ' <span class="req">*</span>' : '' ?><?php if ($r['instrucao']): ?> — <span class="text-muted"><?= Security::esc($r['instrucao']) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<form method="POST" action="<?= Security::esc(APP_URL) ?>/professor/atividades/nova" enctype="multipart/form-data" novalidate>
  <?= Security::csrfField() ?>
  <input type="hidden" name="nucleo_id" value="<?= (int) $nucleo['id'] ?>">

  <div class="card mb-4">
    <div class="card-body">
      <?php if ($chamadas): ?>
      <div class="form-group">
        <label class="form-label" for="chamada_id">Aula</label>
        <select id="chamada_id" name="chamada_id" class="form-control <?= isset($errors['chamada_id']) ? 'is-invalid' : '' ?>" data-mostra-se-zero="outraData">
          <?php foreach ($chamadas as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $chamadaSel === (int) $c['id'] ? 'selected' : '' ?>>
              <?= date('d/m/Y', strtotime($c['data_aula'])) ?><?= $c['horario_inicio'] ? ' às ' . substr($c['horario_inicio'], 0, 5) : '' ?><?= $monitor ? ' · ' . Security::esc($c['professor_nome']) : '' ?><?= $c['total_atividades'] ? ' (já tem atividade)' : '' ?>
            </option>
          <?php endforeach; ?>
          <option value="0" <?= !$chamadaSel ? 'selected' : '' ?>>Aula sem chamada: informar data</option>
        </select>
        <?php if (isset($errors['chamada_id'])): ?><div class="form-error"><?= Security::esc($errors['chamada_id']) ?></div><?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="grid-2" id="outraData">
        <?php if ($monitor): ?>
        <div class="form-group">
          <label class="form-label" for="professor_id">Professor da aula <span class="req">*</span></label>
          <select id="professor_id" name="professor_id" class="form-control <?= isset($errors['professor_id']) ? 'is-invalid' : '' ?>">
            <?php if (count($professores) !== 1): ?><option value="">Selecione…</option><?php endif; ?>
            <?php foreach ($professores as $pr): ?>
              <option value="<?= $pr['id'] ?>" <?= ($oldData['professor_id'] ?? '') == $pr['id'] ? 'selected' : '' ?>><?= Security::esc($pr['nome']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['professor_id'])): ?><div class="form-error"><?= Security::esc($errors['professor_id']) ?></div><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="form-group">
          <label class="form-label" for="data">Data <span class="req">*</span></label>
          <input type="date" id="data" name="data" class="form-control <?= isset($errors['data']) ? 'is-invalid' : '' ?>"
                 value="<?= Security::esc($oldData['data'] ?? $dataHoje) ?>" max="<?= date('Y-m-d') ?>" required>
          <?php if (isset($errors['data'])): ?><div class="form-error"><?= Security::esc($errors['data']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="horario">Horário (opcional)</label>
          <input type="time" id="horario" name="horario" class="form-control <?= isset($errors['horario']) ? 'is-invalid' : '' ?>" value="<?= $val('horario') ?>">
          <?php if (isset($errors['horario'])): ?><div class="form-error"><?= Security::esc($errors['horario']) ?></div><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="descricao">O que aconteceu <span class="req">*</span></label>
        <textarea id="descricao" name="descricao" class="form-control <?= isset($errors['descricao']) ? 'is-invalid' : '' ?>" rows="4" required><?= $val('descricao') ?></textarea>
        <?php if (isset($errors['descricao'])): ?><div class="form-error"><?= Security::esc($errors['descricao']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="observacoes">Observações</label>
        <textarea id="observacoes" name="observacoes" class="form-control" rows="2"><?= $val('observacoes') ?></textarea>
      </div>

      <div class="form-group m-0">
        <label class="form-label" for="evidencias">Fotos da atividade</label>
        <input type="file" id="evidencias" name="evidencias[]" class="form-control" accept="image/*" multiple
               data-max-arquivo="<?= $data['limites']['arquivo'] ?>" data-max-total="<?= $data['limites']['total'] ?>" data-max-qtd="<?= $data['limites']['qtd'] ?>">
        <?php $_nao = array_column(array_filter($data['semImagem'], fn($a) => $a['autoriza_imagem'] !== null), 'nome'); $_resta = count($data['semImagem']) - count($_nao); ?>
        <?php if ($_nao): ?><div class="alert alert-warning mt-2"><?= Icone::svg('warning') ?><span><b>Não podem aparecer nas fotos:</b> <?= Security::esc(implode(', ', $_nao)) ?>.</span></div><?php endif; ?>
        <?php if ($_resta): ?><div class="form-hint"><?= Texto::qtd($_resta, 'aluno ainda não respondeu', 'alunos ainda não responderam') ?> sobre o uso de imagem.</div><?php endif; ?>
        <div class="form-hint">A foto é guardada como foi tirada, sem corte. O carimbo de data e local é preservado.</div>
        <?php if (isset($errors['evidencias'])): ?><div class="form-error"><?= Security::esc($errors['evidencias']) ?></div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary">
      <?= Icone::svg('check') ?>
      Salvar atividade
    </button>
    <a href="<?= Security::esc(APP_URL) ?>/professor/atividades" class="btn btn-outline">Cancelar</a>
  </div>
</form>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
