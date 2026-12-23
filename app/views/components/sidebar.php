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
        ['href' => APP_URL . '/admin/dashboard',     'label' => 'Painel',         'icon' => 'squares-four', 'key' => 'dashboard',    'perm' => 'dashboard.visualizar'],
        ['label' => 'Cadastros', 'section' => true],
        ['href' => APP_URL . '/admin/institutos',    'label' => 'Institutos',      'icon' => 'buildings',       'key' => 'institutos',   'perm' => 'institutos.visualizar'],
        ['href' => APP_URL . '/admin/projetos',      'label' => 'Projetos',        'icon' => 'folder',           'key' => 'projetos',     'perm' => 'projetos.visualizar'],
        ['href' => APP_URL . '/admin/nucleos',       'label' => 'Núcleos',         'icon' => 'map-pin',          'key' => 'nucleos',      'perm' => 'nucleos.visualizar'],
        ['href' => APP_URL . '/admin/professores',   'label' => 'Equipe',          'icon' => 'users',            'key' => 'professores',  'perm' => 'equipe.visualizar'],
        ['label' => 'Aulas', 'section' => true],
        ['href' => APP_URL . '/admin/cronograma',    'label' => 'Cronograma',      'icon' => 'calendar-dots',   'key' => 'cronograma',   'perm' => 'cronograma.visualizar'],
        ['href' => APP_URL . '/admin/aulas',         'label' => 'Aulas',           'icon' => 'calendar-check',  'key' => 'aulas',        'perm' => 'aulas.visualizar'],
        ['href' => APP_URL . '/admin/evidencias',    'label' => 'Evidências',      'icon' => 'image',            'key' => 'evidencias',   'perm' => 'evidencias.visualizar'],
        ['href' => APP_URL . '/admin/depoimentos',   'label' => 'Depoimentos',     'icon' => 'quotes',            'key' => 'depoimentos',  'perm' => 'depoimentos.visualizar'],
        ['label' => 'Prestação de contas', 'section' => true],
        ['href' => APP_URL . '/relatorios',          'label' => 'Relatórios',      'icon' => 'clipboard-text',     'key' => 'relatorios_periodo', 'perm' => ['relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar']],
        ['href' => APP_URL . '/admin/prestacao-contas', 'label' => 'Termos e entregas', 'icon' => 'files', 'key' => 'prestacao_contas', 'perm' => 'prestacao_contas.visualizar'],
        ['href' => APP_URL . '/admin/historico',     'label' => 'Aulas antigas',   'icon' => 'clock-counter-clockwise',          'key' => 'historico',    'perm' => 'historico.lancar'],
        ['href' => APP_URL . '/admin/documentos',    'label' => 'Documentos da equipe', 'icon' => 'identification-card',     'key' => 'documentos',   'perm' => 'documentos.visualizar'],
        ['href' => APP_URL . '/admin/despesas',      'label' => 'Pagamentos',      'icon' => 'receipt',          'key' => 'despesas',     'perm' => 'despesas.visualizar'],
        ['href' => APP_URL . '/entregas',            'label' => 'Uniformes',       'icon' => 't-shirt',            'key' => 'entregas',     'perm' => 'entregas.editar'],
        ['href' => APP_URL . '/admin/pesquisas',     'label' => 'Pesquisas',       'icon' => 'star',            'key' => 'pesquisas',    'perm' => 'pesquisas.editar'],
        ['label' => 'Monitoramento', 'section' => true],
        ['href' => APP_URL . '/admin/monitor',       'label' => 'Monitor',         'icon' => 'pulse',         'key' => 'monitor',      'perm' => 'monitoramento.visualizar'],
        ['href' => APP_URL . '/admin/checkins',      'label' => 'Check-ins',       'icon' => 'user-check',          'key' => 'checkins',     'perm' => 'checkins.visualizar'],
        ['href' => APP_URL . '/admin/relatorios',    'label' => 'Consultas',       'icon' => 'chart-bar',      'key' => 'relatorios',   'perm' => 'relatorios.visualizar'],
        ['href' => APP_URL . '/admin/exportacao',    'label' => 'Exportação',      'icon' => 'download-simple',         'key' => 'exportacao',   'perm' => 'exportacao.executar'],
    ];
    // Filtra por permissão (super_admin sempre passa — Permissao::has faz bypass).
    $navItems = array_values(array_filter($navItems, function ($item) use ($uid) {
        // O monitor já tem estes itens no bloco de aulas.
        if (in_array($item['key'] ?? '', ['relatorios_periodo', 'entregas'], true) && Operacional::ehMonitor()) return false;
        return !empty($item['section']) || array_filter((array) $item['perm'], fn($p) => Permissao::has($uid, $p));
    }));
    // Tira títulos de seção que ficaram sem nenhum item.
    $navItems = array_values(array_filter($navItems, fn($item, $i) =>
        empty($item['section']) || (isset($navItems[$i + 1]) && empty($navItems[$i + 1]['section'])),
        ARRAY_FILTER_USE_BOTH));

    if (Operacional::ehMonitor()) {
        array_unshift($navItems,
            ['label' => 'Aulas', 'section' => true],
            ['href' => APP_URL . '/professor/dashboard',  'label' => 'Início',      'icon' => 'house',         'key' => 'inicio_operacional'],
            ['href' => APP_URL . '/professor/frequencia', 'label' => 'Frequência',  'icon' => 'list-checks', 'key' => 'frequencia'],
            ['href' => APP_URL . '/professor/atividades', 'label' => 'Atividades',  'icon' => 'notebook', 'key' => 'atividades'],
            ['href' => APP_URL . '/relatorios',           'label' => 'Relatórios',  'icon' => 'clipboard-text', 'key' => 'relatorios_periodo'],
            ['href' => APP_URL . '/entregas',             'label' => 'Uniformes',   'icon' => 't-shirt',        'key' => 'entregas'],
        );
    }
} elseif ($perfil === 'professor') {
    $navItems = [
        ['label' => 'Visão geral', 'section' => true],
        ['href' => APP_URL . '/professor/dashboard', 'label' => 'Início',         'icon' => 'house', 'key' => 'dashboard'],
        ['label' => 'Núcleo', 'section' => true],
        ['href' => APP_URL . '/professor/alunos',    'label' => 'Alunos',          'icon' => 'users',            'key' => 'alunos'],
        ['href' => APP_URL . '/professor/frequencia','label' => 'Frequência',      'icon' => 'list-checks',     'key' => 'frequencia'],
        ['href' => APP_URL . '/professor/atividades','label' => 'Atividades',      'icon' => 'notebook',     'key' => 'atividades'],
        ['href' => APP_URL . '/relatorios',          'label' => 'Relatórios',      'icon' => 'clipboard-text',     'key' => 'relatorios_periodo'],
        ['href' => APP_URL . '/entregas',            'label' => 'Uniformes',       'icon' => 't-shirt',            'key' => 'entregas'],
        ['href' => APP_URL . '/professor/agenda',    'label' => 'Minha agenda',    'icon' => 'calendar-dots',   'key' => 'agenda'],
        ['href' => APP_URL . '/professor/justificativas', 'label' => 'Justificativas', 'icon' => 'file-text',   'key' => 'justificativas'],
    ];
} elseif ($perfil === 'aluno') {
    $navItems = [
        ['label' => 'Aluno', 'section' => true],
        ['href' => APP_URL . '/aluno/dashboard',     'label' => 'Início',         'icon' => 'house', 'key' => 'dashboard'],
    ];
}
?>
<aside class="sidebar" id="sidebar" role="navigation" aria-label="Menu principal">

  <a href="<?= Security::esc(APP_URL) ?>/" class="sidebar-logo">
    <?php require __DIR__ . '/simbolo.php'; ?>
    <?= Security::esc(APP_NAME) ?>
  </a>

  <nav class="sidebar-nav">
    <?php foreach ($navItems as $item): ?>
      <?php if (!empty($item['section'])): ?>
        <div class="sidebar-section-label"><?= Security::esc($item['label']) ?></div>
      <?php else: $_on = $activePage === $item['key']; ?>
        <a href="<?= Security::esc($item['href']) ?>" class="sidebar-link<?= $_on ? ' active' : '' ?>"<?= $_on ? ' aria-current="page"' : '' ?>>
          <?= Icone::svg($item['icon']) ?><?= Icone::svg($item['icon'] . '-fill', 'ic-ativo') ?>
          <?= Security::esc($item['label']) ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

</aside>
