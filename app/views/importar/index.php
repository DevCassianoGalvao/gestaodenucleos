<?php
$pageTitle  = 'Importar planilhas';
$activePage = 'importar';
$url = Security::esc(APP_URL);
$ordem = array_diff_key($tipos, ['completo' => 1]);
ob_start();
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Importar planilhas</h1>
    <p class="page-desc">Traga de uma vez o que você já tem. O sistema mostra tudo para conferir antes de gravar.</p>
  </div>
  <div class="page-actions"><a href="<?= $url ?>/ajuda/importar" class="btn btn-outline"><?= Icone::svg('question') ?>Como importar</a></div>
</div>

<?php if (isset($tipos['completo'])): ?>
<section class="card mb-6">
  <div class="card-body importar-destaque">
    <span class="icone-caixa"><?= Icone::svg('stack') ?></span>
    <div><h2 class="card-title">Projeto completo</h2><p class="text-muted"><?= $tipos['completo'][2] ?>. Serve para projeto novo e para os que já terminaram.</p></div>
    <span class="btn-par"><a href="<?= $url ?>/importar/completo" class="btn btn-primary">Importar projeto completo</a><a href="<?= $url ?>/ajuda/importar-projeto-completo" class="btn btn-outline" title="Como importar" aria-label="Como importar um projeto completo"><?= Icone::svg('question') ?></a></span>
  </div>
</section>
<?php endif; ?>

<section class="card mb-6">
  <div class="card-header"><h2 class="card-title"><?= isset($tipos['completo']) ? 'Ou uma parte de cada vez, nesta ordem' : 'O que você quer importar' ?></h2></div>
  <div class="card-body corpo-lista">
    <?php foreach ($ordem as $t => [$titulo, $icone, $sobre, $artigo]): ?>
    <div class="linha-item importar-linha">
      <span class="icone-caixa"><?= Icone::svg($icone) ?></span>
      <div class="importar-texto"><div class="forte"><?= $titulo ?></div><div class="text-sm text-muted"><?= $sobre ?></div></div>
      <span class="btn-par"><a href="<?= $url ?>/importar/<?= $t ?>" class="btn btn-outline" aria-label="Importar <?= mb_strtolower($titulo) ?>">Importar</a><a href="<?= $url ?>/ajuda/<?= $artigo ?>" class="btn btn-outline" title="Como importar" aria-label="Como importar <?= mb_strtolower($titulo) ?>"><?= Icone::svg('question') ?></a></span>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($ultimas): ?>
<section class="card">
  <div class="card-header"><h2 class="card-title">Últimas importações</h2></div>
  <div class="card-body corpo-lista">
    <?php foreach ($ultimas as $i): $n = array_sum(array_column(json_decode($i['resumo'], true)['abas'] ?? [], 'novos')); ?>
    <a class="linha-item" href="<?= $url ?>/importacao/<?= $i['id'] ?>">
      <div><div class="forte"><?= ImportacaoModelo::TIPOS[$i['tipo']][0] ?? '' ?></div><div class="text-sm text-muted"><?= date('d/m/Y H:i', strtotime($i['concluido_em'] ?? $i['criado_em'])) ?> · <?= Security::esc($i['quem']) ?> · <?= Security::esc($i['arquivo_nome']) ?></div></div>
      <?php if ($i['status'] === 'desfeita'): ?><span class="badge badge-cinza">Desfeita</span><?php else: ?><span class="badge badge-verde"><?= Texto::qtd($n, 'cadastro', 'cadastros') ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
