<?php
$pageTitle  = 'Avisos';
$activePage = 'avisos';
$url = Security::esc(APP_URL);
$v   = fn($k, $p = '') => Security::esc($antigo[$k] ?? $p);
$err = function (string $k) use ($errors): void { if (isset($errors[$k])) echo '<div class="form-error">' . Security::esc($errors[$k]) . '</div>'; };
ob_start();
?>
<div class="page-header"><h1 class="page-title">Avisos</h1><p class="page-desc">Recado que aparece na tela inicial de quem dá aula, até a pessoa tocar em “Entendi”</p></div>

<?php if ($destinos): ?>
<details class="card mb-6" <?= $errors || !$avisos ? 'open' : '' ?>><summary class="card-header"><strong>Escrever aviso</strong></summary>
<form method="POST" action="<?= $url ?>/admin/avisos" class="card-body"><?= Security::csrfField() ?>
  <div class="form-group"><label class="form-label" for="titulo">Título</label><input id="titulo" name="titulo" class="form-control" maxlength="120" required value="<?= $v('titulo') ?>" placeholder="Ex: Reunião na sexta-feira"><?php $err('titulo'); ?></div>
  <div class="form-group"><label class="form-label" for="texto">Mensagem</label><textarea id="texto" name="texto" class="form-control" rows="4" maxlength="3000" required><?= $v('texto') ?></textarea><?php $err('texto'); ?></div>
  <div class="grid-2">
    <div class="form-group"><label class="form-label" for="destino">Quem recebe</label><select id="destino" name="destino" class="form-control" required><?php foreach ($destinos as $k => $r): ?><option value="<?= $k ?>" <?= ($antigo['destino'] ?? null) === (string) $k ? 'selected' : '' ?>><?= Security::esc($r) ?></option><?php endforeach; ?></select><?php $err('destino'); ?></div>
    <div class="form-group"><label class="form-label" for="ate">Mostrar até</label><input type="date" id="ate" name="ate" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= $v('ate', date('Y-m-d', strtotime('+7 days'))) ?>"><?php $err('ate'); ?></div>
  </div>
  <label class="opcao mb-4"><input type="checkbox" name="para_alunos" value="1" <?= !empty($antigo['para_alunos']) ? 'checked' : '' ?>> Mostrar também para os alunos</label>
  <button class="btn btn-primary">Publicar aviso</button>
</form></details>
<?php endif; ?>

<?php if (!$avisos): ?><div class="card"><div class="empty-state"><?= Icone::svg('megaphone') ?><p>Nenhum aviso publicado.</p></div></div><?php endif; ?>
<?php foreach ($avisos as $a): $lidos = array_filter($a['equipe'], fn($p) => $p['lido_em']); $faltam = array_filter($a['equipe'], fn($p) => !$p['lido_em']); $noAr = $a['ate'] >= date('Y-m-d'); ?>
<div class="card mb-4"><div class="card-header"><h2 class="card-title"><?= Security::esc($a['titulo']) ?></h2><span class="badge badge-<?= $noAr ? 'verde' : 'cinza' ?>"><?= $noAr ? 'No ar até ' . date('d/m', strtotime($a['ate'])) : 'Encerrado' ?></span></div>
  <div class="card-body">
    <p><?= nl2br(Security::esc($a['texto'])) ?></p>
    <p class="text-sm text-muted mt-2"><?= Security::esc($a['nucleo'] ? 'Núcleo ' . $a['nucleo'] : ($a['projeto'] ? 'Projeto ' . $a['projeto'] : 'Todos os núcleos')) ?><?= $a['para_alunos'] ? ', com alunos' : '' ?> · <?= Security::esc($a['autor'] ?? '') ?>, <?= date('d/m/Y', strtotime($a['criado_em'])) ?></p>
    <div class="flex gap-3 flex-wrap mt-4 alinha-topo">
      <?php if ($a['equipe']): ?><details class="mais"><summary class="btn btn-outline btn-sm">Lido por <?= count($lidos) ?> de <?= Texto::qtd(count($a['equipe']), 'professor', 'professores') ?></summary>
        <div class="mt-2 text-sm"><?php if ($faltam): ?><p><b>Ainda não leram:</b> <?= Security::esc(implode(', ', array_column($faltam, 'nome'))) ?></p><?php endif; ?><?php if ($lidos): ?><p><b>Leram:</b> <?= Security::esc(implode(', ', array_column($lidos, 'nome'))) ?></p><?php endif; ?></div></details><?php endif; ?>
      <?php if (AvisosController::podeApagar($a, $destinos)): ?><form method="POST" action="<?= $url ?>/admin/avisos/<?= $a['id'] ?>/excluir"><?= Security::csrfField() ?><button class="btn btn-outline btn-sm" data-confirm="Apagar este aviso? Ele some da tela de todos.">Apagar</button></form><?php endif; ?>
    </div>
  </div></div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
