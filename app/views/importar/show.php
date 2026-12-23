<?php
$conferindo = $i['status'] === 'conferencia';
$pageTitle  = $conferindo ? 'Conferir importação' : 'Importação';
$activePage = Auth::perfil() === 'professor' ? 'alunos' : 'importar';
$url  = Security::esc(APP_URL);
$meu  = (int) $i['usuario_id'] === (int) Auth::id();
$onde = ['institutos' => '/admin/institutos', 'projetos' => '/admin/projetos', 'nucleos' => '/admin/nucleos', 'equipe' => '/admin/professores', 'alunos' => '/alunos', 'horarios' => '/admin/cronograma', 'aulas' => '/admin/historico', 'relatorios' => '/relatorios/anteriores'];
$lista = function (array $recados): void { foreach ($recados as $msg => $r): ?>
  <div class="linha-bloco"><div class="forte"><?= Security::esc($msg) ?></div>
    <?php if ($r['n'] === 1): ?><p class="text-sm text-muted">Linha <?= $r['linhas'][0][0] ?><?= $r['linhas'][0][1] !== '' ? ': ' . Security::esc($r['linhas'][0][1]) : '' ?></p>
    <?php else: ?><details class="mais"><summary>Em <?= $r['n'] ?> linhas</summary><ul class="importar-linhas"><?php foreach ($r['linhas'] as [$n, $t]): ?><li><span class="text-muted">Linha <?= $n ?></span> <?= Security::esc($t) ?></li><?php endforeach; ?><?php if ($r['n'] > count($r['linhas'])): ?><li class="text-muted">e mais <?= $r['n'] - count($r['linhas']) ?></li><?php endif; ?></ul></details><?php endif; ?>
  </div>
<?php endforeach; };
ob_start();
?>
<div class="page-header">
  <div>
    <a class="voltar" href="<?= Security::esc(APP_URL . ($conferindo ? $refazer : (Auth::perfil() === 'professor' ? '/professor/alunos' : '/importar'))) ?>"><?= Icone::svg('arrow-left') ?> <?= $conferindo ? 'Enviar outra planilha' : (Auth::perfil() === 'professor' ? 'Alunos' : 'Importar planilhas') ?></a>
    <h1 class="page-title"><?= $conferindo ? 'Confira antes de gravar' : ($i['status'] === 'desfeita' ? 'Importação desfeita' : 'Importação concluída') ?></h1>
    <p class="page-desc"><?= $titulo ?> · <?= Security::esc($i['arquivo_nome']) ?></p>
  </div>
</div>

<div class="grid grid-3 mb-6">
  <div class="stat-card"><div class="stat-label"><?= Icone::svg('check-circle') ?><?= $conferindo ? 'Vão entrar' : 'Entraram' ?></div><div class="stat-value"><?= $novos ?></div></div>
  <div class="stat-card"><div class="stat-label"><?= Icone::svg('copy') ?>Já existiam</div><div class="stat-value"><?= $existe ?></div><div class="stat-sub">Ficam como estão</div></div>
  <div class="stat-card"><div class="stat-label"><?= Icone::svg('warning-circle') ?>Com problema</div><div class="stat-value<?= $erros ? ' tom-erro' : '' ?>"><?= $erros ?></div><div class="stat-sub"><?= $conferindo ? 'Não entram' : 'Não entraram' ?></div></div>
</div>

<?php if ($conferindo): ?>
<div class="card mb-6"><div class="card-body importar-decide">
  <?php if ($novos): ?>
    <p><b><?= $erros ? 'Dá para importar assim mesmo.' : 'Tudo certo.' ?></b> <?= $erros ? 'As linhas com problema ficam de fora. Depois, arrume na planilha e envie de novo: o que já entrou não se repete.' : 'Olhe a lista abaixo e, se estiver como você espera, confirme.' ?></p>
  <?php else: ?>
    <p><b>Nada para importar.</b> <?= $erros ? 'Arrume os pontos abaixo na planilha e envie de novo.' : 'Tudo o que está na planilha já existe no sistema.' ?></p>
  <?php endif; ?>
  <div class="flex gap-2 flex-wrap mt-4">
    <?php if ($novos && $meu): ?><form method="POST" action="<?= $url ?>/importacao/<?= $i['id'] ?>/confirmar" enctype="multipart/form-data"><?= Security::csrfField() ?><button type="submit" class="btn btn-primary"><?= Icone::svg('check-circle') ?>Confirmar importação</button></form><?php endif; ?>
    <a href="<?= Security::esc(APP_URL . $refazer) ?>" class="btn btn-outline">Enviar outra planilha</a>
  </div>
</div></div>
<?php endif; ?>

<?php if ($senhas): ?>
<section class="card mb-6">
  <div class="card-header"><h2 class="card-title">Senhas para passar à equipe</h2><a class="btn btn-outline btn-sm" href="<?= $url ?>/importacao/<?= $i['id'] ?>/senhas"><?= Icone::svg('download-simple') ?>Baixar lista</a></div>
  <div class="card-body">
    <div class="alert alert-warning mb-4"><?= Icone::svg('warning-circle') ?><span>Anote ou baixe agora. Por segurança, as senhas não aparecem depois que você sair. No primeiro acesso, cada pessoa cria a própria senha.</span></div>
    <div class="table-wrap"><table class="responsive-table"><thead><tr><th>Nome</th><th>E-mail</th><th>Senha provisória</th><th class="ta-r">Enviar</th></tr></thead><tbody>
    <?php foreach ($senhas as $s): $w = Aluno::whats($s['telefone'], 'Olá, ' . explode(' ', $s['nome'])[0] . '! Seu acesso ao sistema ' . APP_NAME . ': ' . APP_URL . '/login' . "\nE-mail: {$s['email']}\nSenha provisória: {$s['senha']}\nNo primeiro acesso você cria a sua senha."); ?>
      <tr><td data-label="Nome" data-primary><?= Security::esc($s['nome']) ?></td><td data-label="E-mail"><?= Security::esc($s['email']) ?></td><td data-label="Senha provisória"><code class="senha-prov"><?= Security::esc($s['senha']) ?></code></td>
        <td class="ta-r" data-label="Enviar"><?php if ($w): ?><a class="btn btn-outline btn-sm" href="<?= Security::esc($w) ?>" target="_blank" rel="noopener"><?= Icone::svg('whatsapp-logo') ?>WhatsApp</a><?php else: ?><span class="text-muted">sem telefone</span><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </div>
</section>
<?php endif; ?>

<?php if ($resumo['avisos'] && $i['status'] !== 'desfeita'): ?>
<div class="alert alert-info mb-6"><?= Icone::svg('info') ?><span><?= implode('<br>', array_map([Security::class, 'esc'], $resumo['avisos'])) ?></span></div>
<?php endif; ?>

<?php foreach ($abas as $aba => $a): $rec = $a['recados'] ?? []; if ($i['status'] === 'desfeita') break; ?>
<section class="card mb-6">
  <div class="card-header"><h2 class="card-title"><?= ImportacaoModelo::TIPOS[$aba][0] ?></h2>
    <span class="flex gap-2 flex-wrap items-center"><?php if ($a['novos']): ?><span class="badge badge-verde"><?= $a['novos'] . ($conferindo ? ($a['novos'] === 1 ? ' vai entrar' : ' vão entrar') : ($a['novos'] === 1 ? ' entrou' : ' entraram')) ?></span><?php endif; ?><?php if ($a['existe']): ?><span class="badge badge-cinza"><?= Texto::qtd($a['existe'], 'já existia', 'já existiam') ?></span><?php endif; ?><?php if ($a['erros']): ?><span class="badge badge-vermelho"><?= $a['erros'] ?> com problema</span><?php endif; ?></span></div>
  <div class="card-body corpo-lista">
    <?php if (!empty($rec['erro'])): ?><div class="importar-recado erro"><p class="form-secao"><?= Icone::svg('warning-circle') ?>Arrume na planilha</p><?php $lista($rec['erro']); ?></div><?php endif; ?>
    <?php if (!empty($rec['aviso'])): ?><details class="importar-recado aviso"<?= count($rec['aviso']) <= 3 ? ' open' : '' ?>><summary class="form-secao"><?= Icone::svg('info') ?>Para você saber (<?= count($rec['aviso']) ?>)<?= Icone::svg('caret-down') ?></summary><?php $lista($rec['aviso']); ?></details><?php endif; ?>
    <?php if ($a['linhas']): ?><details class="mais"<?= count($a['linhas']) <= 12 ? ' open' : '' ?>><summary>Ver a lista</summary><ul class="importar-linhas"><?php foreach ($a['linhas'] as [$n, $sit, $t]): ?><li<?= $sit === 'existe' ? ' class="text-muted"' : '' ?>><?= Security::esc($t) ?><?= $sit === 'existe' ? ' <span class="badge badge-cinza">já existia</span>' : '' ?></li><?php endforeach; ?><?php if ($a['novos'] + $a['existe'] > count($a['linhas'])): ?><li class="text-muted">e mais <?= $a['novos'] + $a['existe'] - count($a['linhas']) ?></li><?php endif; ?></ul></details><?php endif; ?>
    <?php if ($i['status'] === 'concluida' && $a['novos'] && (Auth::perfil() !== 'professor' || $aba === 'alunos')): ?><p class="mt-4 mb-4"><a href="<?= $url . $onde[$aba] ?>" class="btn btn-outline btn-sm">Abrir <?= mb_strtolower(ImportacaoModelo::TIPOS[$aba][0]) ?><?= Icone::svg('arrow-right') ?></a></p><?php endif; ?>
  </div>
</section>
<?php endforeach; ?>

<?php if ($i['status'] === 'concluida'): ?>
<form method="POST" action="<?= $url ?>/importacao/<?= $i['id'] ?>/desfazer" class="importar-desfazer"><?= Security::csrfField() ?>
  <p class="text-muted">Subiu a planilha errada? Dá para desfazer enquanto ninguém usou esses dados.</p>
  <button class="btn btn-danger" data-confirm="Desfazer a importação? Tudo o que ela criou será apagado."><?= Icone::svg('arrow-u-up-left') ?>Desfazer importação</button>
</form>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
