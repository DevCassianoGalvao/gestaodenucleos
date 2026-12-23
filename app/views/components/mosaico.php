<?php
/**
 * Mosaico geométrico do sistema (mesmas formas do símbolo). Espera $mosaico = [linhas].
 * Letras: a b c d = quarto de círculo com o canto em cima-esq., cima-dir., baixo-dir., baixo-esq.;
 * o = círculo; m n = meio círculo em cima / embaixo; "." = vazio. O número é a cor (0 a 4).
 */
$_cores = ['#2458A6', '#6E9BD8', '#B9CDEB', '#E07B2A', '#1D4788'];
$_l = strlen($mosaico[0]) / 2; ?>
<svg class="mosaico" viewBox="0 0 <?= $_l * 10 ?> <?= count($mosaico) * 10 ?>" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
<?php foreach ($mosaico as $_y => $_linha) foreach (str_split($_linha, 2) as $_x => $_p):
    if ($_p[0] === '.') continue;
    $_d = ['a' => 'M0 0h10A10 10 0 0 1 0 10z', 'b' => 'M10 0v10A10 10 0 0 1 0 0z', 'c' => 'M10 10H0A10 10 0 0 1 10 0z', 'd' => 'M0 10V0A10 10 0 0 1 10 10z',
           'o' => 'M5 0a5 5 0 1 1 0 10a5 5 0 0 1 0-10z', 'm' => 'M0 5a5 5 0 0 1 10 0z', 'n' => 'M0 5a5 5 0 0 0 10 0z'][$_p[0]]; ?>
<path transform="translate(<?= $_x * 10 ?> <?= $_y * 10 ?>)" d="<?= $_d ?>" fill="<?= $_cores[(int) $_p[1]] ?>"/>
<?php endforeach; ?>
</svg>
