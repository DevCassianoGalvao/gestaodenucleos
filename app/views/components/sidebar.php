<?php
$perfil     = Auth::perfil();
$activePage = $activePage ?? '';
$uid        = Auth::id();

// Nav definitions per profile. Itens da área administrativa carregam 'perm' —
// só aparecem se o usuário (super_admin ou gestor) tiver a permissão. Isso é
// só UX: a proteção de verdade é feita em cada controller (Permissao::requer).
$navItems = [];

if (in_array($perfil, ['super_admin', 'gestor'], true)) {
    $navItems = [
        ['label' => 'Visão geral', 'section' => true],
        ['href' => APP_URL . '/admin/dashboard',     'label' => 'Painel',         'icon' => 'gauge', 'key' => 'dashboard',    'perm' => 'dashboard.visualizar'],
        ['label' => 'Cadastros', 'section' => true, 'icon' => 'folder'],
        ['href' => APP_URL . '/admin/institutos',    'label' => 'Institutos',      'icon' => 'buildings',       'key' => 'institutos',   'perm' => 'institutos.visualizar'],
        ['href' => APP_URL . '/admin/projetos',      'label' => 'Projetos',        'icon' => 'folder',           'key' => 'projetos',     'perm' => 'projetos.visualizar'],
        ['href' => APP_URL . '/admin/nucleos',       'label' => 'Núcleos',         'icon' => 'map-pin',          'key' => 'nucleos',      'perm' => 'nucleos.visualizar'],
        ['href' => APP_URL . '/admin/professores',   'label' => 'Equipe',          'icon' => 'users',            'key' => 'professores',  'perm' => 'equipe.visualizar'],
        ['href' => APP_URL . '/importar',            'label' => 'Importar planilhas', 'icon' => 'file-arrow-up',   'key' => 'importar',     'perm' => ['projetos.editar', 'nucleos.editar', 'equipe.criar', 'alunos.editar', 'cronograma.administrar', 'historico.lancar', 'relatorios.preencher']],
        ['label' => 'Alunos', 'section' => true, 'icon' => 'student'],
        ['href' => APP_URL . '/alunos',              'label' => 'Alunos',          'icon' => 'student',         'key' => 'alunos',       'perm' => 'alunos.visualizar'],
        ['href' => APP_URL . '/alunos/faltando',     'label' => 'Alunos faltando', 'icon' => 'user-minus',      'key' => 'faltando',     'perm' => 'alunos.visualizar'],
        ['href' => APP_URL . '/certificados',        'label' => 'Certificados',    'icon' => 'certificate',     'key' => 'certificados', 'perm' => 'alunos.visualizar'],
        ['label' => 'Aulas', 'section' => true, 'icon' => 'calendar-check'],
        ['href' => APP_URL . '/admin/cronograma',    'label' => 'Cronograma',      'icon' => 'calendar-dots',   'key' => 'cronograma',   'perm' => 'cronograma.visualizar'],
        ['href' => APP_URL . '/admin/aulas',         'label' => 'Aulas',           'icon' => 'calendar-check',  'key' => 'aulas',        'perm' => 'aulas.visualizar'],
        ['href' => APP_URL . '/admin/feriados',      'label' => 'Feriados',        'icon' => 'calendar-x',      'key' => 'feriados',     'perm' => 'aulas.cancelar'],
        ['href' => APP_URL . '/admin/avisos',        'label' => 'Avisos',          'icon' => 'megaphone',       'key' => 'avisos',       'perm' => 'avisos.editar'],
        ['href' => APP_URL . '/admin/evidencias',    'label' => 'Fotos das aulas', 'icon' => 'image',            'key' => 'evidencias',   'perm' => 'evidencias.visualizar'],
        ['href' => APP_URL . '/admin/depoimentos',   'label' => 'Depoimentos',     'icon' => 'quotes',            'key' => 'depoimentos',  'perm' => 'depoimentos.visualizar'],
        ['label' => 'Prestação de contas', 'section' => true, 'icon' => 'files'],
        ['href' => APP_URL . '/relatorios',          'label' => 'Relatórios',      'icon' => 'clipboard-text',     'key' => 'relatorios_periodo', 'perm' => ['relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar']],
        ['href' => APP_URL . '/admin/prestacao-contas', 'label' => 'Termos e entregas', 'icon' => 'files', 'key' => 'prestacao_contas', 'perm' => 'prestacao_contas.visualizar'],
        ['href' => APP_URL . '/admin/historico',     'label' => 'Aulas antigas',   'icon' => 'clock-counter-clockwise',          'key' => 'historico',    'perm' => 'historico.lancar'],
        ['href' => APP_URL . '/admin/documentos',    'label' => 'Documentos da equipe', 'icon' => 'identification-card',     'key' => 'documentos',   'perm' => 'documentos.visualizar'],
        ['href' => APP_URL . '/admin/despesas',      'label' => 'Pagamentos',      'icon' => 'receipt',          'key' => 'despesas',     'perm' => 'despesas.visualizar'],
        ['href' => APP_URL . '/entregas',            'label' => 'Uniformes',       'icon' => 't-shirt',            'key' => 'entregas',     'perm' => 'entregas.editar'],
        ['href' => APP_URL . '/admin/pesquisas',     'label' => 'Pesquisas',       'icon' => 'star',            'key' => 'pesquisas',    'perm' => 'pesquisas.editar'],
        ['label' => 'Acompanhamento', 'section' => true, 'icon' => 'chart-bar'],
        ['href' => APP_URL . '/admin/monitor',       'label' => 'Atividade dos professores', 'icon' => 'pulse',         'key' => 'monitor',      'perm' => 'monitoramento.visualizar'],
        ['href' => APP_URL . '/admin/checkins',      'label' => 'Check-ins',       'icon' => 'user-check',          'key' => 'checkins',     'perm' => 'checkins.visualizar'],
        ['href' => APP_URL . '/admin/relatorios',    'label' => 'Consultas',       'icon' => 'chart-bar',      'key' => 'relatorios',   'perm' => 'relatorios.visualizar'],
        ['href' => APP_URL . '/admin/exportacao',    'label' => 'Baixar lista de alunos', 'icon' => 'download-simple',         'key' => 'exportacao',   'perm' => 'exportacao.executar'],
    ];
    // Filtra por permissão (super_admin sempre passa — Permissao::has faz bypass).
    $navItems = array_values(array_filter($navItems, function ($item) use ($uid) {
        // O monitor já tem estes itens no bloco de aulas.
        if (in_array($item['key'] ?? '', ['relatorios_periodo', 'entregas', 'alunos', 'faltando', 'certificados'], true) && Operacional::ehMonitor()) return false;
        return !empty($item['section']) || array_filter((array) $item['perm'], fn($p) => Permissao::has($uid, $p));
    }));
    // Tira títulos de seção que ficaram sem nenhum item.
    $navItems = array_values(array_filter($navItems, fn($item, $i) =>
        empty($item['section']) || (isset($navItems[$i + 1]) && empty($navItems[$i + 1]['section'])),
        ARRAY_FILTER_USE_BOTH));

    if (Operacional::ehMonitor()) {
        array_unshift($navItems,
            ['label' => 'Registro das aulas', 'section' => true, 'icon' => 'notebook', 'aberto' => true],
            ['href' => APP_URL . '/professor/dashboard',  'label' => 'Início',      'icon' => 'house',         'key' => 'inicio_operacional'],
            ['href' => APP_URL . '/professor/frequencia', 'label' => 'Chamadas',    'icon' => 'list-checks', 'key' => 'frequencia'],
            ['href' => APP_URL . '/professor/atividades', 'label' => 'Atividades',  'icon' => 'notebook', 'key' => 'atividades'],
            ['href' => APP_URL . '/alunos',               'label' => 'Alunos',      'icon' => 'student',     'key' => 'alunos'],
            ['href' => APP_URL . '/alunos/faltando',      'label' => 'Alunos faltando', 'icon' => 'user-minus', 'key' => 'faltando'],
            ['href' => APP_URL . '/certificados',         'label' => 'Certificados', 'icon' => 'certificate', 'key' => 'certificados'],
            ['href' => APP_URL . '/relatorios',           'label' => 'Relatórios',  'icon' => 'clipboard-text', 'key' => 'relatorios_periodo'],
            ['href' => APP_URL . '/entregas',             'label' => 'Uniformes',   'icon' => 't-shirt',        'key' => 'entregas'],
        );
    }
} elseif ($perfil === 'professor') {
    $navItems = [
        ['label' => 'Visão geral', 'section' => true],
        ['href' => APP_URL . '/professor/dashboard', 'label' => 'Início',         'icon' => 'house', 'key' => 'dashboard'],
        ['label' => 'Meu núcleo', 'section' => true, 'icon' => 'map-pin', 'aberto' => true],
        ['href' => APP_URL . '/professor/alunos',    'label' => 'Alunos',          'icon' => 'users',            'key' => 'alunos'],
        ['href' => APP_URL . '/professor/frequencia','label' => 'Chamadas',        'icon' => 'list-checks',     'key' => 'frequencia'],
        ['href' => APP_URL . '/alunos/faltando',     'label' => 'Alunos faltando', 'icon' => 'user-minus',      'key' => 'faltando'],
        ['href' => APP_URL . '/professor/atividades','label' => 'Atividades',      'icon' => 'notebook',     'key' => 'atividades'],
        ['href' => APP_URL . '/relatorios',          'label' => 'Relatórios',      'icon' => 'clipboard-text',     'key' => 'relatorios_periodo'],
        ['href' => APP_URL . '/entregas',            'label' => 'Uniformes',       'icon' => 't-shirt',            'key' => 'entregas'],
        ['href' => APP_URL . '/certificados',        'label' => 'Certificados',    'icon' => 'certificate',     'key' => 'certificados'],
        ['href' => APP_URL . '/professor/agenda',    'label' => 'Minha agenda',    'icon' => 'calendar-dots',   'key' => 'agenda'],
        ['href' => APP_URL . '/professor/justificativas', 'label' => 'Justificativas', 'icon' => 'file-text',   'key' => 'justificativas'],
    ];
} elseif ($perfil === 'aluno') {
    $navItems = [
        ['label' => 'Aluno', 'section' => true, 'icon' => 'student', 'aberto' => true],
        ['href' => APP_URL . '/aluno/dashboard',     'label' => 'Início',         'icon' => 'house', 'key' => 'dashboard'],
        ['href' => APP_URL . '/aluno/ficha',         'label' => 'Minha ficha',    'icon' => 'identification-card', 'key' => 'ficha'],
    ];
}

// Agrupa em blocos: cada título vira um grupo que abre e fecha; grupo de um item só vira link direto.
$_grupos = [];
foreach ($navItems as $_i) {
    if (!empty($_i['section'])) { $_grupos[] = $_i + ['itens' => []]; continue; }
    $_grupos[array_key_last($_grupos)]['itens'][] = $_i;
}
$_link = function (array $item) use ($activePage): void { $on = $activePage === $item['key']; ?>
        <a href="<?= Security::esc($item['href']) ?>" class="sidebar-link<?= $on ? ' active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
          <?= Icone::svg($item['icon']) ?>
          <span><?= Security::esc($item['label']) ?></span>
        </a>
<?php };
?>
<aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu principal">

  <div class="sidebar-topo">
    <a href="<?= Security::esc(APP_URL) ?>/" class="sidebar-logo">
      <?php require __DIR__ . '/simbolo.php'; ?>
      <span><?= Security::esc(APP_NAME) ?></span>
    </a>
    <button type="button" class="sidebar-fechar" id="sidebarFechar" aria-label="Fechar menu"><?= Icone::svg('x') ?></button>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($_grupos as $_n => $_g):
      if (count($_g['itens']) === 1 && empty($_g['aberto'])) { $_link($_g['itens'][0]); continue; }
      $_ativo = in_array($activePage, array_column($_g['itens'], 'key'), true); ?>
      <div class="menu-grupo<?= $_ativo ? ' tem-ativo' : '' ?>" data-grupo="<?= Security::esc($_g['label']) ?>">
        <button type="button" class="menu-grupo-titulo" aria-expanded="<?= $_ativo || !empty($_g['aberto']) ? 'true' : 'false' ?>" aria-controls="grupo<?= $_n ?>">
          <?= Icone::svg($_g['icon']) ?><span><?= Security::esc($_g['label']) ?></span><?= Icone::svg('caret-down', 'seta') ?>
        </button>
        <div class="menu-grupo-itens" id="grupo<?= $_n ?>" data-nome="<?= Security::esc($_g['label']) ?>"><div><?php array_map($_link, $_g['itens']); ?></div></div>
      </div>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-pe">
    <?php $_link(['href' => APP_URL . '/ajuda', 'label' => 'Central de ajuda', 'icon' => 'lifebuoy', 'key' => 'ajuda']); ?>
    <button type="button" class="sidebar-link" id="sidebarRecolher" aria-pressed="false"><?= Icone::svg('sidebar-simple') ?><span>Recolher menu</span></button>
  </div>

</aside>
<script>
// Antes de a tela aparecer: grupos do menu como a pessoa deixou.
(function () {
  var g = {}; try { g = JSON.parse(localStorage.getItem('menu_grupos') || '{}'); } catch (_) {}
  document.querySelectorAll('.menu-grupo').forEach(function (e) {
    var v = g[e.dataset.grupo];
    if (v != null && !(e.classList.contains('tem-ativo') && !v)) e.firstElementChild.setAttribute('aria-expanded', v);
  });
})();
</script>
