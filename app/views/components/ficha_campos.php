<?php
/**
 * Responsável, emergência, saúde e uso de imagem. Usado no cadastro do professor,
 * no convite e na ficha preenchida pelo próprio aluno.
 * Espera $v (valor do campo) e $errors. $_simples = sem cartões; $_exige = campos obrigatórios.
 */
$_simples = $_simples ?? false;
$_exige   = $_exige ?? false;
$_req  = $_exige ? ' <span class="req">*</span>' : '';
$_erro = function (string $c) use ($errors): void { if (!empty($errors[$c])) echo '<div class="form-error">' . Security::esc($errors[$c]) . '</div>'; };
$_abre = function (string $t, string $d = '') use ($_simples): void {
    echo $_simples ? '<hr class="divider"><p class="form-secao">' . $t . '</p>' . ($d ? '<p class="text-sm text-muted mb-4">' . $d . '</p>' : '')
        : '<div class="card mb-4"><div class="card-header"><div><h2 class="card-title">' . $t . '</h2>' . ($d ? '<p class="text-sm text-muted">' . $d . '</p>' : '') . '</div></div><div class="card-body">';
};
$_fecha = function () use ($_simples): void { if (!$_simples) echo '</div></div>'; };
$_img = (string) $v('autoriza_imagem');
?>
<?php $_abre('Responsável', 'Preencha se o aluno tem menos de 18 anos.'); ?>
  <div class="form-group">
    <label class="form-label" for="responsavel_nome">Nome do responsável</label>
    <input type="text" id="responsavel_nome" name="responsavel_nome" class="form-control" maxlength="150" value="<?= $v('responsavel_nome') ?>">
    <?php $_erro('responsavel_nome'); ?>
  </div>
  <div class="grid-2">
    <div class="form-group">
      <label class="form-label" for="responsavel_parentesco">Quem é do aluno</label>
      <select id="responsavel_parentesco" name="responsavel_parentesco" class="form-control">
        <option value="">Escolha…</option>
        <?php foreach (Aluno::PARENTESCOS as $_p): ?><option <?= $v('responsavel_parentesco') === $_p ? 'selected' : '' ?>><?= $_p ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="responsavel_telefone">Telefone do responsável</label>
      <input type="tel" id="responsavel_telefone" name="responsavel_telefone" class="form-control" maxlength="20" value="<?= $v('responsavel_telefone') ?>" placeholder="(21) 99999-9999">
      <?php $_erro('responsavel_telefone'); ?>
    </div>
  </div>
<?php $_fecha(); $_abre('Emergência e saúde', 'Só o professor e a coordenação veem.'); ?>
  <div class="grid-2">
    <div class="form-group">
      <label class="form-label" for="emergencia_nome">Quem chamar em uma emergência</label>
      <input type="text" id="emergencia_nome" name="emergencia_nome" class="form-control" maxlength="150" value="<?= $v('emergencia_nome') ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="emergencia_telefone">Telefone de emergência<?= $_req ?></label>
      <input type="tel" id="emergencia_telefone" name="emergencia_telefone" class="form-control" maxlength="20" value="<?= $v('emergencia_telefone') ?>" placeholder="(21) 99999-9999">
      <?php $_erro('emergencia_telefone'); ?>
    </div>
  </div>
  <div class="form-group">
    <label class="form-label" for="saude_obs">Cuidados de saúde</label>
    <textarea id="saude_obs" name="saude_obs" class="form-control" rows="3" maxlength="2000" placeholder="Ex: alergia, asma, remédio de uso diário, lesão"><?= $v('saude_obs') ?></textarea>
    <div class="form-hint">Deixe em branco se não houver.</div>
  </div>
<?php $_fecha(); $_abre('Uso de imagem', 'Fotos e vídeos das aulas podem aparecer nos relatórios e na divulgação do projeto.'); ?>
  <fieldset class="form-group">
    <legend class="form-label">O aluno pode aparecer nas fotos e nos vídeos?<?= $_req ?></legend>
    <div class="escolha">
      <?php foreach (['1' => 'Sim, autorizo', '0' => 'Não autorizo'] + ($_exige ? [] : ['' => 'Ainda não respondeu']) as $_k => $_t): ?>
        <label><input type="radio" name="autoriza_imagem" value="<?= $_k ?>" <?= $_img === (string) $_k && !($_exige && $_img === '') ? 'checked' : '' ?>> <?= $_t ?></label>
      <?php endforeach; ?>
    </div>
    <?php $_erro('autoriza_imagem'); ?>
    <div class="form-hint">Para menor de 18 anos, quem responde é o responsável. Dá para mudar depois.</div>
  </fieldset>
<?php $_fecha(); ?>
