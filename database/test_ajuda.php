<?php

/**
 * Confere a central de ajuda com o sistema: php database/test_ajuda.php
 * Não usa banco. Rodar sempre que mudar tela, menu, botão ou artigo.
 */
if (PHP_SAPI !== 'cli') exit(1);

$raiz  = dirname(__DIR__);
$ajuda = require $raiz . '/app/ajuda/artigos.php';
$erros = [];

// Tudo o que a pessoa pode ler nas telas.
$telas = '';
foreach (['app/views', 'app/helpers', 'app/controllers', 'public/assets/js'] as $pasta) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$raiz/$pasta", FilesystemIterator::SKIP_DOTS)) as $arq) {
        if (!str_contains($arq->getPathname(), 'views/ajuda')) $telas .= file_get_contents($arq->getPathname()) . "\n";
    }
}
$telas = mb_strtolower(preg_replace('/\s+/u', ' ', $telas));

// Destaques que são ênfase, não nome de botão.
$enfase = $ajuda['enfase'] ?? [];

$menu = file_get_contents("$raiz/app/views/components/sidebar.php");
preg_match_all("/'key' => '([a-z_-]+)'/", $menu, $m);
$chaves = array_diff(array_unique($m[1]), ['ajuda']);

preg_match('/\'GET\'\s*=>\s*\[(.*?)\n    \]/s', file_get_contents("$raiz/public/index.php"), $m);
preg_match_all("#'(/[^']*)'\s*=>\s*\['#", $m[1] ?? '', $r);
$rotas = $r[1];
if (!$rotas) $erros[] = 'Não achei as rotas GET em public/index.php.';

$comArtigo = [];
foreach ($ajuda['artigos'] as $slug => $a) {
    if (!isset($ajuda['categorias'][$a['categoria'] ?? ''])) $erros[] = "$slug: categoria inválida.";
    foreach (['titulo', 'resumo', 'passos'] as $campo) if (empty($a[$campo])) $erros[] = "$slug: falta $campo.";
    $comArtigo = array_merge($comArtigo, $a['telas'] ?? []);
    if (isset($a['abrir']) && !array_filter($rotas, fn($r) => preg_match('#^' . preg_replace('/\\{\w+\}/', '[a-z0-9-]+', $r) . '$#', strtok($a['abrir'][0], '?')))) $erros[] = "$slug: o botão leva a {$a['abrir'][0]}, que não existe.";
    $texto = implode("\n", [$a['resumo'], ...$a['passos'], ...($a['dicas'] ?? [])]);
    if (substr_count($texto, '**') % 2) $erros[] = "$slug: ** sem par.";
    preg_match_all('/\*\*(.+?)\*\*/u', $texto, $n);
    foreach ($n[1] as $nome) {
        if (!in_array($nome, $enfase, true) && !str_contains($telas, mb_strtolower($nome))) $erros[] = "$slug: \"$nome\" não aparece em nenhuma tela.";
    }
}
foreach (array_diff($chaves, $comArtigo) as $k) $erros[] = "Menu \"$k\" sem artigo.";
foreach (array_diff(array_unique($comArtigo), $chaves, ['senha', 'conta']) as $k) $erros[] = "Tela \"$k\" citada nos artigos não existe no menu.";

echo $erros ? implode("\n", $erros) . "\n" . count($erros) . " problema(s).\n" : count($ajuda['artigos']) . " artigos conferidos, tudo certo.\n";
exit($erros ? 1 : 0);
