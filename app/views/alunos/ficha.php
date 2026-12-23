<?php
$pageTitle  = $aluno['nome'];
$activePage = 'alunos';
$detalhe    = 'Ficha';
$url   = Security::esc(APP_URL);
$falta = Aluno::falta($aluno);
$idade = Aluno::idade($aluno['data_nascimento']);
$pct   = $freq['aulas'] ? round($freq['presencas'] / $freq['aulas'] * 100) : null;
$tel   = function (?string $t): string {
    if (!$t) return '<span class="text-muted">Não informado</span>';
    $w = Aluno::whats($t);
    return '<a href="tel:' . Security::esc(preg_replace('/[^\d+]/', '', $t)) . '">' . Security::esc($t) . '</a>'
        . ($w ? ' <a class="btn btn-whatsapp btn-sm" target="_blank" rel="noopener" href="' . Security::esc($w) . '">' . Icone::svg('whatsapp-logo') . 'WhatsApp</a>' : '');
};
$txt = fn($v) => $v ? nl2br(Security::esc($v)) : '<span class="text-muted">Não informado</span>';
ob_start();
?>
<div class="page-header">
  <div>
    <a class="voltar" href="<?= $url ?><?= $podeEditar ? '/professor/alunos' : '/alunos' ?>"><?= Icone::svg('arrow-left') ?> Alunos</a>
    <div class="flex items-center gap-3">
      <?php if ($aluno['foto']): ?><img class="foto-redonda" width="56" height="56" alt="" src="<?= Security::esc(APP_URL . '/uploads/' . $aluno['foto']) ?>"><?php endif; ?>
      <div><h1 class="page-title"><?= Security::esc($aluno['nome']) ?></h1>
      <p class="page-desc"><?= Security::esc($aluno['nucleo']) ?><?= $idade !== null ? ' · ' . Texto::qtd($idade, 'ano', 'anos') : '' ?>
        <?php if ($aluno['status'] !== 'ativo'): ?> · <span class="badge badge-<?= $aluno['status'] === 'espera' ? 'amarelo' : 'cinza' ?>"><?= $aluno['status'] === 'espera' ? 'Em espera' : 'Inativo' ?></span><?php endif; ?></p></div>
    </div>
  </div>
  <div class="page-actions">
    <?php if ($aluno['status'] !== 'ativo' && $podeAtivar): ?><form method="POST" action="<?= $url ?>/alunos/<?= $aluno['id'] ?>/ativar"><?= Security::csrfField() ?><button class="btn btn-primary"><?= $aluno['status'] === 'espera' ? 'Chamar para a turma' : 'Reativar' ?></button></form><?php endif; ?>
    <?php if ($freq['presencas']): ?><a class="btn btn-outline" href="<?= $url ?>/certificados?nucleo=<?= $aluno['nucleo_id'] ?>&amp;aluno=<?= $aluno['id'] ?>"><?= Icone::svg('certificate') ?>Certificado</a><?php endif; ?>
    <?php if ($podeEditar): ?><a class="btn btn-<?= $falta ? 'primary' : 'outline' ?>" href="<?= $url ?>/professor/alunos/<?= $aluno['id'] ?>/editar?nucleo=<?= $aluno['nucleo_id'] ?>">Editar ficha</a><?php endif; ?>
  </div>
</div>

<?php if ($aluno['saude_obs']): ?><div class="alert alert-error mb-4"><?= Icone::svg('first-aid-kit') ?><span><b>Cuidados de saúde:</b> <?= nl2br(Security::esc($aluno['saude_obs'])) ?></span></div><?php endif; ?>
<?php if ($falta): ?><div class="alert alert-warning mb-4"><?= Icone::svg('warning') ?><span>Ficha incompleta. Falta: <?= Security::esc(implode(', ', $falta)) ?>.</span></div><?php endif; ?>

<div class="grid-2 mb-4 alinha-topo">
  <div class="card"><div class="card-header"><h2 class="card-title">Emergência</h2></div><div class="card-body"><dl class="campos m-0">
    <div><dt>Quem chamar</dt><dd><?= $txt($aluno['emergencia_nome']) ?></dd></div><div><dt>Telefone</dt><dd><?= $tel($aluno['emergencia_telefone']) ?></dd></div>
  </dl></div></div>
  <div class="card"><div class="card-header"><h2 class="card-title">Responsável</h2></div><div class="card-body"><dl class="campos m-0">
    <div><dt>Nome</dt><dd><?= $txt($aluno['responsavel_nome']) ?><?= $aluno['responsavel_parentesco'] ? ' (' . Security::esc($aluno['responsavel_parentesco']) . ')' : '' ?></dd></div><div><dt>Telefone</dt><dd><?= $tel($aluno['responsavel_telefone']) ?></dd></div>
  </dl></div></div>
</div>

<div class="card mb-4"><div class="card-header"><h2 class="card-title">Dados do aluno</h2></div><div class="card-body"><dl class="campos m-0">
  <div><dt>Nascimento</dt><dd><?= $aluno['data_nascimento'] ? date('d/m/Y', strtotime($aluno['data_nascimento'])) : $txt(null) ?></dd></div>
  <div><dt>WhatsApp ou telefone</dt><dd><?= $tel($aluno['whatsapp'] ?: $aluno['telefone']) ?></dd></div>
  <div><dt>E-mail</dt><dd><?= $txt($aluno['email']) ?></dd></div>
  <div><dt>Uso de imagem</dt><dd><?php if ($aluno['autoriza_imagem'] === null): ?><span class="badge badge-amarelo">Sem resposta</span><?php else: ?><span class="badge badge-<?= $aluno['autoriza_imagem'] ? 'verde' : 'vermelho' ?>"><?= $aluno['autoriza_imagem'] ? 'Autoriza' : 'Não autoriza' ?></span>
    <?php if ($aluno['autoriza_imagem_em']): ?><div class="text-xs text-muted leve mt-1">Registrado em <?= date('d/m/Y', strtotime($aluno['autoriza_imagem_em'])) ?><?= $autorizouPor ? ' por ' . Security::esc($autorizouPor) : '' ?></div><?php endif; ?><?php endif; ?></dd></div>
  <div><dt>Frequência</dt><dd><?= $pct === null ? 'Nenhuma aula ainda' : "$pct% ({$freq['presencas']} de " . Texto::qtd((int) $freq['aulas'], 'aula', 'aulas') . ')' ?></dd></div>
  <div><dt>Última presença</dt><dd><?= $freq['ultima'] ? date('d/m/Y', strtotime($freq['ultima'])) : '—' ?></dd></div>
</dl></div></div>

<div class="card"><div class="card-header"><h2 class="card-title">Conversas com a família</h2></div><div class="card-body corpo-lista">
  <?php foreach ($contatos as $c): ?><div class="linha-item"><div><div><?= $c['observacao'] ? Security::esc($c['observacao']) : 'Falou com a família' ?></div><div class="text-sm text-muted"><?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?><?= $c['por'] ? ' · ' . Security::esc($c['por']) : '' ?></div></div></div><?php endforeach; ?>
  <?php if (!$contatos): ?><p class="text-muted mt-2 mb-2">Nenhuma conversa anotada. As conversas são anotadas em “Alunos faltando”.</p><?php endif; ?>
</div></div>
<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
