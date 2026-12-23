<?php
// Recados da coordenação e feriados próximos, no alto da tela inicial.
require_once ROOT_PATH . '/app/helpers/Avisos.php';
$_uid = (int) Auth::id();
foreach (Avisos::doUsuario($_uid) as $_a): ?>
<div class="card mb-4 aviso"><div class="card-body">
  <?= Icone::svg('megaphone') ?>
  <div><h2 class="card-title"><?= Security::esc($_a['titulo']) ?></h2><p><?= nl2br(Security::esc($_a['texto'])) ?></p>
    <p class="text-sm text-muted"><?= Security::esc($_a['autor'] ?? 'Coordenação') ?>, <?= date('d/m', strtotime($_a['criado_em'])) ?></p></div>
  <form method="POST" action="<?= Security::esc(APP_URL) ?>/avisos/<?= $_a['id'] ?>/lido"><?= Security::csrfField() ?><button class="btn btn-primary btn-sm">Entendi</button></form>
</div></div>
<?php endforeach;
$_dias = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
foreach (Avisos::feriados($_uid) as $_f): ?>
<div class="alert alert-info mb-4"><?= Icone::svg('calendar-x') ?><span><b>Sem aula <?= $_f['data'] === date('Y-m-d') ? 'hoje' : $_dias[(int) date('w', strtotime($_f['data']))] . ', ' . date('d/m', strtotime($_f['data'])) ?>:</b> <?= Security::esc($_f['nome']) ?><?= $_f['nucleo'] && Auth::perfil() !== 'aluno' ? ' (' . Security::esc($_f['nucleo']) . ')' : '' ?></span></div>
<?php endforeach; ?>
