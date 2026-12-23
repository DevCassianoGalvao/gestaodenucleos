<?php
$pageTitle  = 'Gerar Convite — Professor';
$activePage = 'professores';

$nucleos   = $nucleos   ?? [];
$inviteUrl = $inviteUrl ?? null;

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/professores" class="voltar"><?= Icone::svg('arrow-left') ?> Equipe</a>
    <h1 class="page-title">Convidar professor</h1>
    <p class="page-desc">O link gerado expira em 7 dias e é de uso único</p>
  </div>
</div>

<?php if ($inviteUrl): ?>
<!-- Link gerado -->
<div class="card mb-6 narrow-card invite-success-card">
  <div class="card-body">
    <div class="flex items-center gap-3 mb-4">
      <div class="icone-caixa ok">
        <?= Icone::svg('check-circle') ?>
      </div>
      <div>
        <div class="forte tom-ok">Convite gerado com sucesso!</div>
        <div class="text-sm text-muted">Copie o link abaixo e envie ao professor pelo WhatsApp ou e-mail.</div>
      </div>
    </div>

    <div class="invite-url-box">
      <?= Security::esc($inviteUrl) ?>
    </div>

    <div class="responsive-actions">
      <button type="button" id="copyBtn" class="btn btn-primary"
              data-url="<?= Security::esc($inviteUrl) ?>">
        <?= Icone::svg('copy') ?>
        Copiar link
      </button>
      <a href="https://wa.me/?text=<?= urlencode('Olá! Você foi convidado para se cadastrar na plataforma Gestão de Núcleos. Acesse o link para completar seu cadastro: ' . $inviteUrl) ?>"
         target="_blank" rel="noopener" class="btn btn-outline btn-whatsapp">
        <?= Icone::svg('whatsapp-logo') ?>
        Enviar via WhatsApp
      </a>
    </div>

    <div class="alert alert-warning mt-4 text-sm">
      <?= Icone::svg('warning') ?>
      <span>Este link só aparece uma vez. Copie agora. Após o cadastro, o link é invalidado automaticamente.</span>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Form -->
<div class="card narrow-card-sm">
  <div class="card-header">
    <h2 class="card-title">Configurar convite</h2>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/professores/convite" novalidate>
      <?= Security::csrfField() ?>

      <div class="form-group">
        <label class="form-label" for="nucleo_id">Núcleo de destino <span class="req">*</span></label>
        <select id="nucleo_id" name="nucleo_id" class="form-control" required>
          <option value="">Selecione o núcleo do professor…</option>
          <?php foreach ($nucleos as $n): ?>
            <option value="<?= $n['id'] ?>"><?= Security::esc($n['projeto'] . ' — ' . $n['nome']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-hint">O professor será vinculado automaticamente a este núcleo ao se cadastrar.</div>
      </div>

      <hr class="divider">

      <p class="form-label">Envio por e-mail (opcional)</p>

      <div class="form-group">
        <label class="form-label" for="nome_destinatario">Nome do professor</label>
        <input type="text" id="nome_destinatario" name="nome_destinatario" class="form-control"
               placeholder="Ex: João Silva">
      </div>

      <div class="form-group">
        <label class="form-label" for="email_destinatario">E-mail do professor</label>
        <input type="email" id="email_destinatario" name="email_destinatario" class="form-control"
               placeholder="professor@email.com">
        <div class="form-hint">Se preenchido, o link será enviado automaticamente por e-mail.</div>
      </div>

      <div class="alert alert-info text-sm">
        <?= Icone::svg('info') ?>
        <span>Gerar um novo convite para o mesmo núcleo invalida o convite anterior pendente.</span>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary btn-full">
          <?= Icone::svg('link-simple') ?>
          Gerar link de convite
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('copyBtn');
  if (!btn) return;
  btn.addEventListener('click', function () {
    navigator.clipboard.writeText(btn.dataset.url).then(function () {
      btn.innerHTML = '<?= Icone::svg('check') ?> Copiado!';
      setTimeout(function () {
        btn.innerHTML = '<?= Icone::svg('copy') ?> Copiar link';
      }, 2500);
    });
  });
});
</script>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
