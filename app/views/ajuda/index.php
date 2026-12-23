<?php
$pageTitle  = 'Central de ajuda';
$activePage = 'ajuda';
ob_start();
?>
<div class="vitrine ajuda-capa"><?php require ROOT_PATH . '/app/views/components/mosaico_faixa.php'; ?>
  <h1 class="page-title">Como podemos ajudar?</h1>
  <label class="so-leitor" for="ajudaBusca">Buscar na ajuda</label>
  <div class="ajuda-busca"><?= Icone::svg('magnifying-glass') ?><input type="search" id="ajudaBusca" class="form-control" placeholder="Ex.: enviar foto" autocomplete="off"></div>
</div>

<p id="ajudaResultado" class="mb-4 text-muted" role="status" hidden></p>

<?php if ($daTela): ?>
<section class="card mb-6 ajuda-bloco">
  <div class="card-header"><h2 class="card-title">Sobre a tela em que você estava</h2></div>
  <div class="card-body corpo-lista"><?php foreach ($daTela as $slug => $a): ?><a class="ajuda-link" href="<?= Security::esc(APP_URL . '/ajuda/' . $slug) ?>"><?= Security::esc($a['titulo']) ?><?= Icone::svg('caret-right') ?></a><?php endforeach; ?></div>
</section>
<?php endif; ?>

<div class="ajuda-grade">
<?php foreach ($categorias as $chave => [$nome, $icone, $sobre]): $itens = array_filter($artigos, fn($a) => $a['categoria'] === $chave); if (!$itens) continue; ?>
  <section class="card ajuda-categoria">
    <div class="ajuda-cabeca"><span class="icone-caixa"><?= Icone::svg($icone) ?></span><div><h2 class="card-title"><?= $nome ?></h2><p class="text-sm text-muted"><?= $sobre ?></p></div></div>
    <div class="card-body corpo-lista">
      <?php foreach ($itens as $slug => $a): $busca = implode(' ', [$a['titulo'], $a['resumo'], $a['busca'] ?? '', implode(' ', $a['passos']), implode(' ', $a['dicas'] ?? [])]); ?>
      <a class="ajuda-link" href="<?= Security::esc(APP_URL . '/ajuda/' . $slug) ?>" data-busca="<?= Security::esc(str_replace('**', '', $busca)) ?>">
        <span><?= Security::esc($a['titulo']) ?><?php if (!empty($a['orienta'])): ?> <small class="badge badge-cinza"><?= $a['orienta'] ?></small><?php endif; ?></span><?= Icone::svg('caret-right') ?>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>

<section class="card mt-6 ajuda-bloco">
  <div class="card-header"><h2 class="card-title">Novidades do sistema</h2></div>
  <div class="card-body corpo-lista">
    <?php foreach (array_slice($novidades, 0, 8) as [$dia, $titulo, $texto]): ?>
    <div class="linha-bloco"><div class="forte"><?= Security::esc($titulo) ?> <span class="text-sm text-muted leve"><?= date('d/m/Y', strtotime($dia)) ?></span></div><p class="text-muted"><?= Security::esc($texto) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<script>
(function () {
  var campo = document.getElementById('ajudaBusca'), aviso = document.getElementById('ajudaResultado');
  function limpa(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  var links = Array.from(document.querySelectorAll('[data-busca]')).map(function (a) { return [a, limpa(a.dataset.busca)]; });
  // Palavras que não ajudam a achar nada ("como", "para"...) ficam de fora.
  var SOBRA = ['como', 'para', 'uma', 'que', 'por', 'com', 'dos', 'das', 'quero', 'fazer', 'faco', 'onde', 'meu', 'minha', 'nao'];
  function busca() {
    var termos = limpa(campo.value).split(/[^a-z0-9]+/).filter(function (t) { return t.length > 2 && SOBRA.indexOf(t) < 0; })
      .map(function (t) { return t.length > 5 ? t.slice(0, -2) : t.replace(/s$/, ''); }), n = 0;
    links.forEach(function (l) {
      var ok = termos.every(function (t) { return l[1].indexOf(t) >= 0; });
      l[0].hidden = !ok; if (ok) n++;
    });
    document.querySelectorAll('.ajuda-categoria').forEach(function (c) { c.hidden = !c.querySelector('[data-busca]:not([hidden])'); });
    document.querySelectorAll('.ajuda-bloco').forEach(function (b) { b.hidden = termos.length > 0; });
    aviso.hidden = !termos.length;
    aviso.textContent = n ? n + (n === 1 ? ' resposta encontrada' : ' respostas encontradas') : 'Nada encontrado com essas palavras. Tente outra, como "chamada", "foto" ou "relatório", ou pergunte à coordenação.';
  }
  campo.addEventListener('input', busca);
  busca();
})();
</script>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
