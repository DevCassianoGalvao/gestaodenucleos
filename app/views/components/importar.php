<?php
/** Botão "Importar planilha" com o tutorial ao lado. Espera $importar = tipo; $importarNucleo ou $importarProjeto já deixam escolhido. */
require_once ROOT_PATH . '/app/helpers/ImportacaoModelo.php';
if (ImportacaoModelo::pode($importar)):
  $_q = array_filter(['nucleo' => $importarNucleo ?? null, 'projeto' => $importarProjeto ?? null]);
  $_u = Security::esc(APP_URL); ?>
<span class="btn-par">
  <a href="<?= $_u ?>/importar/<?= $importar . ($_q ? '?' . Security::esc(http_build_query($_q)) : '') ?>" class="btn btn-outline"><?= Icone::svg('file-arrow-up') ?>Importar planilha</a>
  <a href="<?= $_u ?>/ajuda/<?= ImportacaoModelo::TIPOS[$importar][3] ?>" class="btn btn-outline" title="Como importar" aria-label="Como importar: ver o passo a passo"><?= Icone::svg('question') ?></a>
</span>
<?php endif; ?>
