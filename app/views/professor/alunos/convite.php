<?php
$pageTitle    = 'Convidar alunos';
$activePage   = 'alunos';

$conviteAtivo = $conviteAtivo ?? null;
$inviteUrl    = $inviteUrl    ?? null;

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/professor/alunos" class="voltar"><?= Icone::svg('arrow-left') ?> Alunos</a>
    <h1 class="page-title">Convidar alunos</h1>
    <p class="page-desc">Compartilhe o link — múltiplos alunos podem se cadastrar até o link expirar</p>
  </div>
</div>

<?php if ($inviteUrl): ?>
<div class="card mb-6 narrow-card invite-success-card">
  <div class="card-body">
    <div class="flex items-center gap-3 mb-4">
      <div class="icone-caixa ok">
        <?= Icone::svg('check-circle') ?>
      </div>
      <div>
        <div class="forte tom-ok">Link gerado com sucesso!</div>
        <div class="text-sm text-muted">Envie pelo WhatsApp, grupo ou onde preferir.</div>
      </div>
    </div>

    <div class="invite-url-box">
      <?= Security::esc($inviteUrl) ?>
    </div>

    <div class="responsive-actions">
      <button type="button" id="copyBtn" class="btn btn-primary" data-url="<?= Security::esc($inviteUrl) ?>">
        <?= Icone::svg('copy') ?>
        Copiar link
      </button>
      <a href="https://wa.me/?text=<?= urlencode('Olá! Para se cadastrar no nosso núcleo, acesse o link abaixo e preencha seus dados: ' . $inviteUrl) ?>"
         target="_blank" rel="noopener" class="btn btn-outline btn-whatsapp">
        <?= Icone::svg('whatsapp-logo') ?>
        Enviar via WhatsApp
      </a>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="stack-card-list">

  <!-- Status do link atual -->
  <?php if ($conviteAtivo): ?>
  <div class="card">
    <div class="card-header flex items-center justify-between">
      <h2 class="card-title">Link ativo</h2>
      <span class="badge badge-verde">Válido</span>
    </div>
    <div class="card-body">
      <div class="text-sm mb-4">
        Expira em: <strong><?= date('d/m/Y \à\s H:i', strtotime($conviteAtivo['expira_em'])) ?></strong>
      </div>
      <div class="alert alert-info text-sm mb-4">
        <?= Icone::svg('info') ?>
        <span>Múltiplos alunos podem usar este link até a validade. Gerar um novo link revoga o atual.</span>
      </div>
      <form method="POST" action="<?= Security::esc(APP_URL) ?>/professor/alunos/convite/revogar">
        <?= Security::csrfField() ?>
    <input type="hidden" name="nucleo_id" value="<?= (int) Operacional::nucleo()['id'] ?>">
        <button type="submit" class="btn btn-danger btn-sm"
                data-confirm="Revogar link? Alunos com o link antigo não poderão mais se cadastrar.">
          <?= Icone::svg('x-circle') ?>
          Revogar link atual
        </button>
      </form>
    </div>
  </div>
  <?php else: ?>
  <div class="card">
    <div class="card-header flex items-center justify-between">
      <h2 class="card-title">Nenhum link ativo</h2>
      <span class="badge badge-cinza">Sem link</span>
    </div>
    <div class="card-body">
      <p class="text-sm text-muted">Gere um link de convite para que os alunos possam se cadastrar no seu núcleo.</p>
    </div>
  </div>
  <?php endif; ?>

  <!-- Gerar novo link -->
  <div class="card">
    <div class="card-header"><h2 class="card-title">Gerar novo link</h2></div>
    <div class="card-body">
      <p class="text-sm mb-4">
        O link expira em <strong>7 dias</strong> e pode ser usado por múltiplos alunos.
        <?php if ($conviteAtivo): ?>
          <span class="tom-erro">Gerar um novo link revogará o link atual.</span>
        <?php endif; ?>
      </p>
      <form method="POST" action="<?= Security::esc(APP_URL) ?>/professor/alunos/convite">
        <?= Security::csrfField() ?>
    <input type="hidden" name="nucleo_id" value="<?= (int) Operacional::nucleo()['id'] ?>">
        <div class="mb-4">
          <p class="form-label">Enviar convite por e-mail (opcional)</p>
          <div class="form-group mb-2">
            <input type="text" name="nome_destinatario" class="form-control mb-2" placeholder="Nome do aluno">
            <input type="email" name="email_destinatario" class="form-control" placeholder="E-mail do aluno">
            <div class="form-hint">Se preenchido, o link será enviado por e-mail ao aluno.</div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">
          <?= Icone::svg('link-simple') ?>
          Gerar novo link de convite
        </button>
      </form>
    </div>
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
