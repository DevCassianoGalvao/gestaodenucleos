<?php

class AjudaController
{
    public function __construct()
    {
        Auth::requireAuth();
        require_once ROOT_PATH . '/app/helpers/Ajuda.php';
    }

    /** GET /ajuda — central completa. Com ?tela=chave&trecho=1 devolve só a ajuda daquela tela, para a gaveta. */
    public function index(): void
    {
        $artigos = Ajuda::visiveis();
        $tela    = (string) ($_GET['tela'] ?? '');
        $daTela  = array_filter($artigos, fn($a) => empty($a['orienta']) && in_array($tela, $a['telas'] ?? [], true));

        // Primeiro o que é principalmente desta tela.
        uasort($daTela, fn($a, $b) => array_search($tela, $a['telas'], true) <=> array_search($tela, $b['telas'], true));

        if (isset($_GET['trecho'])) {
            require ROOT_PATH . '/app/views/ajuda/_trecho.php';
            return;
        }
        $categorias = Ajuda::dados()['categorias'];
        $novidades  = Ajuda::dados()['novidades'];
        require ROOT_PATH . '/app/views/ajuda/index.php';
    }

    /** GET /ajuda/{artigo} */
    public function show(string $slug): void
    {
        $artigos = Ajuda::visiveis();
        $artigo  = $artigos[$slug] ?? null;
        if (!$artigo) {
            http_response_code(404);
            require_once ROOT_PATH . '/app/views/errors/404.php';
            exit;
        }
        $categoria = Ajuda::dados()['categorias'][$artigo['categoria']];
        $outros    = array_slice(array_filter($artigos, fn($a, $s) => $s !== $slug && $a['categoria'] === $artigo['categoria'], ARRAY_FILTER_USE_BOTH), 0, 5, true);
        require ROOT_PATH . '/app/views/ajuda/show.php';
    }
}
