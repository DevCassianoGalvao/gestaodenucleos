<?php
// Navegação do celular para quem dá aula. O restante das telas fica em "Menu".
if (Auth::perfil() === 'professor' || Operacional::ehMonitor()): ?>
<nav class="barra-inferior" aria-label="Atalhos">
  <?php foreach ([
    ['/professor/dashboard',  'Início',     'house',          Auth::perfil() === 'professor' ? 'dashboard' : 'inicio_operacional'],
    ['/professor/frequencia', 'Chamadas',   'list-checks',    'frequencia'],
    ['/professor/atividades', 'Atividades', 'notebook',       'atividades'],
    ['/relatorios',           'Relatórios', 'clipboard-text', 'relatorios_periodo'],
  ] as [$_url, $_rot, $_ic, $_chave]): $_on = ($activePage ?? '') === $_chave; ?>
    <a href="<?= Security::esc(APP_URL . $_url) ?>"<?= $_on ? ' class="active" aria-current="page"' : '' ?>><?= Icone::svg($_ic) ?><?= Icone::svg($_ic . '-fill', 'ic-ativo') ?><?= $_rot ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
