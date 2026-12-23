<?php
$user = Auth::user();
$_titulo = $pageTitle ?? '';
// Trilha: seção do menu › item › tela atual.
$_trilha = []; $_secao = '';
foreach (array_merge($navItems ?? [], [['label' => '', 'section' => true], ['label' => 'Central de ajuda', 'key' => 'ajuda']]) as $_i) {
    if (!empty($_i['section'])) { $_secao = $_i['label']; continue; }
    if ($_i['key'] === ($activePage ?? '')) { $_trilha = array_unique(array_filter([$_secao, $_i['label']])); break; }
}
if (!$_trilha) $_trilha = [$_titulo];
elseif (isset($detalhe)) $_trilha[] = $detalhe;
$_perfil = match (Auth::perfil()) {
    'super_admin' => 'Administração geral',
    'professor'   => 'Professor(a)',
    'aluno'       => 'Aluno(a)',
    default       => Operacional::ehMonitor() ? 'Monitor(a)' : 'Gestão',
};
?>
<header class="top-bar">

  <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="sidebar">
    <?= Icone::svg('list') ?>
  </button>
  <span class="top-bar-title"><?= Security::esc(end($_trilha)) ?></span>

  <div class="trilha">
    <?php foreach (array_values($_trilha) as $_n => $_t): ?>
      <?= $_n ? Icone::svg('caret-down') : '' ?><?= $_n === count($_trilha) - 1 ? '<strong>' . Security::esc($_t) . '</strong>' : '<span>' . Security::esc($_t) . '</span>' ?>
    <?php endforeach; ?>
  </div>

  <a href="<?= Security::esc(APP_URL) ?>/ajuda<?= ($activePage ?? '') && $activePage !== 'ajuda' ? '?tela=' . Security::esc($activePage) : '' ?>" class="botao-ajuda" id="botaoAjuda"<?= ($activePage ?? '') === 'ajuda' ? ' hidden' : '' ?>>
    <?= Icone::svg('question') ?><span>Ajuda</span>
  </a>

  <div class="user-menu" id="userMenu">
    <button class="user-menu-trigger" id="userMenuTrigger" aria-haspopup="true" aria-expanded="false" aria-label="Sua conta">
      <?php if (!empty($user['foto'])): ?>
        <img src="<?= Security::esc(APP_URL . '/uploads/' . $user['foto']) ?>" alt="" class="avatar" width="36" height="36" loading="lazy">
      <?php else: ?>
        <span class="avatar"><?= Security::esc(mb_substr($user['nome'] ?? 'U', 0, 1)) ?></span>
      <?php endif; ?>
      <span class="user-menu-quem"><b><?= Security::esc($user['nome'] ?? '') ?></b><small><?= $_perfil ?></small></span>
      <?= Icone::svg('caret-down') ?>
    </button>
    <div class="user-menu-dropdown" id="userMenuDropdown" role="menu" aria-hidden="true">
      <div class="user-menu-dados">
        <div class="forte"><?= Security::esc($user['nome'] ?? '') ?></div>
        <div class="text-muted"><?= Security::esc($user['email'] ?? '') ?></div>
      </div>
      <a href="<?= Security::esc(APP_URL) ?>/conta" class="user-menu-item" role="menuitem"><?= Icone::svg('user') ?> Meus dados</a>
      <a href="<?= Security::esc(APP_URL) ?>/senha" class="user-menu-item" role="menuitem"><?= Icone::svg('key') ?> Alterar senha</a>
      <a href="<?= Security::esc(APP_URL) ?>/logout" class="user-menu-item" role="menuitem"><?= Icone::svg('sign-out') ?> Sair</a>
    </div>
  </div>
</header>
