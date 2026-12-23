<?php
$pageTitle  = 'Alunos faltando';
$activePage = 'faltando';
$url = Security::esc(APP_URL);
$eu  = explode(' ', Auth::user()['nome'])[0];
$linha = function (array $a) use ($url, $eu, $nucleoId): void {
    $c    = Aluno::contato($a);
    $nome = explode(' ', $a['nome'])[0];
    // Fala com o próprio aluno só quando o número é dele.
    $msg  = $c && $c[1] === $a['nome']
        ? "Olá, $nome! Aqui é $eu, do núcleo {$a['nucleo']}. Sentimos sua falta nas últimas aulas. Está tudo bem? Esperamos você de volta!"
        : "Olá! Aqui é $eu, do núcleo {$a['nucleo']}. Sentimos falta de {$a['nome']} nas últimas aulas. Está tudo bem? Esperamos a volta!";
    $w = $c ? Aluno::whats($c[0], $msg) : null; ?>
  <div class="linha-item falta-item">
    <div>
      <a class="forte" href="<?= $url ?>/alunos/<?= $a['id'] ?>"><?= Security::esc($a['nome']) ?></a>
      <div class="text-sm"><b class="tom-erro"><?= $a['faltas'] ?> faltas seguidas</b><span class="text-muted"> · <?= $a['ultima'] ? 'última presença em ' . date('d/m/Y', strtotime($a['ultima'])) : 'ainda não veio' ?></span></div>
      <div class="text-sm text-muted"><?= Security::esc($a['nucleo']) ?><?= $c ? ' · ' . Security::esc("{$c[1]}: {$c[0]}") : '' ?></div>
      <?php if ($a['contato_em']): ?><div class="text-sm mt-1">Falado em <?= date('d/m', strtotime($a['contato_em'])) ?><?= $a['contato_por'] ? ' por ' . Security::esc(explode(' ', $a['contato_por'])[0]) : '' ?><?= $a['contato_obs'] ? ': ' . Security::esc($a['contato_obs']) : '' ?></div><?php endif; ?>
    </div>
    <div class="acoes">
      <?php if ($w): ?><a class="btn btn-whatsapp btn-sm" target="_blank" rel="noopener" href="<?= Security::esc($w) ?>"><?= Icone::svg('whatsapp-logo') ?>Chamar no WhatsApp</a>
      <?php elseif ($c): ?><a class="btn btn-outline btn-sm" href="tel:<?= Security::esc(preg_replace('/[^\d+]/', '', $c[0])) ?>">Ligar</a>
      <?php elseif (Auth::perfil() === 'professor'): ?><a class="btn btn-outline btn-sm" href="<?= $url ?>/professor/alunos/<?= $a['id'] ?>/editar?nucleo=<?= $a['nucleo_id'] ?>">Completar telefone</a>
      <?php else: ?><span class="text-sm text-muted">Sem telefone na ficha</span><?php endif; ?>
      <details class="mais"><summary class="btn btn-outline btn-sm">Anotar conversa</summary>
        <form method="POST" action="<?= $url ?>/alunos/<?= $a['id'] ?>/contato" class="mt-2"><?= Security::csrfField() ?><input type="hidden" name="nucleo" value="<?= $nucleoId ?>">
          <label class="form-label" for="obs<?= $a['id'] ?>">O que a família disse?</label>
          <textarea id="obs<?= $a['id'] ?>" name="observacao" class="form-control" rows="2" maxlength="500" placeholder="Ex: está doente, volta na semana que vem"></textarea>
          <button class="btn btn-primary btn-sm mt-2">Salvar conversa</button>
        </form></details>
    </div>
  </div>
<?php };
ob_start();
?>
<div class="page-header"><h1 class="page-title">Alunos faltando</h1><p class="page-desc">Quem tem <?= Aluno::FALTAS ?> ou mais faltas seguidas. Quando o aluno volta, o nome sai daqui.</p></div>

<?php if (count($nucleos) > 1): ?>
<form method="GET" class="card mb-4 seletor-nucleo"><div class="card-body"><label class="form-label" for="nucleo">Núcleo</label>
  <select id="nucleo" name="nucleo" class="form-control" onchange="this.form.submit()"><option value="">Todos os núcleos</option><?php foreach ($nucleos as $n): ?><option value="<?= $n['id'] ?>" <?= $n['id'] == $nucleoId ? 'selected' : '' ?>><?= Security::esc($n['projeto'] . ' — ' . $n['nome']) ?></option><?php endforeach; ?></select>
  <noscript><button class="btn btn-outline btn-sm mt-2">Filtrar</button></noscript></div></form>
<?php endif; ?>

<div class="card mb-4"><div class="card-header"><h2 class="card-title">Para falar com a família</h2><?php if ($abertos): ?><span class="badge badge-vermelho"><?= count($abertos) ?></span><?php endif; ?></div>
  <?php if ($abertos): ?><div class="card-body corpo-lista"><?php array_map($linha, $abertos); ?></div>
  <?php else: ?><div class="empty-state"><?= Icone::svg('check-circle') ?><p>Ninguém para chamar agora.</p></div><?php endif; ?>
</div>
<?php if ($falados): ?>
<div class="card"><div class="card-header"><h2 class="card-title">Já falamos com a família</h2><span class="badge badge-cinza"><?= count($falados) ?></span></div>
  <div class="card-body corpo-lista"><?php array_map($linha, $falados); ?></div></div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
