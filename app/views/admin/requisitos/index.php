<?php
$pageTitle  = 'Checklist do projeto';
$activePage = 'projetos';

$projeto    = $data['projeto']    ?? [];
$requisitos = $data['requisitos'] ?? [];
$tipos      = $data['tipos']      ?? [];

ob_start();
?>

<div class="page-header">
  <div>
    <a href="<?= Security::esc(APP_URL) ?>/admin/projetos" class="voltar"><?= Icone::svg('arrow-left') ?> Projetos</a>
    <h1 class="page-title">Checklist do projeto</h1>
    <p class="page-desc"><?= Security::esc($projeto['nome'] ?? '') ?></p>
  </div>
</div>

<div class="callout mb-4 alert alert-info">
  As exigências oficiais de cada projeto (fotos obrigatórias, listas, documentos etc.) ainda serão definidas pelos responsáveis. Use esta tela pra montar o checklist assim que as regras chegarem — o professor vai ver essa lista como guia ao registrar uma atividade.
</div>

<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Adicionar requisito</h2></div>
  <div class="card-body">
    <form method="POST" action="<?= Security::esc(APP_URL) ?>/admin/projetos/<?= $projeto['id'] ?>/requisitos">
      <?= Security::csrfField() ?>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="nome">Nome do requisito <span class="req">*</span></label>
          <input type="text" id="nome" name="nome" class="form-control" maxlength="150" required placeholder="Ex: Foto da atividade">
        </div>
        <div class="form-group">
          <label class="form-label" for="tipo">Tipo</label>
          <select id="tipo" name="tipo" class="form-control">
            <?php foreach ($tipos as $key => $label): ?>
              <option value="<?= $key ?>"><?= Security::esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="quantidade_minima">Quantidade mínima</label>
          <input type="number" id="quantidade_minima" name="quantidade_minima" class="form-control" value="1" min="1">
        </div>
        <div class="form-group opcao-base">
          <label class="opcao">
            <input type="checkbox" name="obrigatorio" value="1" checked>
            Obrigatório
          </label>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="instrucao">Instrução para o professor</label>
        <textarea id="instrucao" name="instrucao" class="form-control" rows="2" placeholder="Ex: Fotografar todos os alunos durante o alongamento"></textarea>
      </div>
      <div class="form-actions justify-end">
        <button type="submit" class="btn btn-primary">
          <?= Icone::svg('plus') ?>
          Adicionar
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <?php if (empty($requisitos)): ?>
    <div class="empty-state">
      <?= Icone::svg('list-checks') ?>
      <p>Nenhum requisito configurado ainda.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="responsive-table">
        <thead>
          <tr><th>Nome</th><th>Tipo</th><th>Obrigatório</th><th>Qtd. mín.</th><th>Status</th><th class="ta-r">Ações</th></tr>
        </thead>
        <tbody>
          <?php foreach ($requisitos as $r): ?>
          <tr>
            <td data-label="Nome" data-primary>
              <?= Security::esc($r['nome']) ?>
              <?php if ($r['instrucao']): ?><div class="text-xs text-muted"><?= Security::esc($r['instrucao']) ?></div><?php endif; ?>
            </td>
            <td data-label="Tipo"><?= Security::esc($tipos[$r['tipo']] ?? $r['tipo']) ?></td>
            <td data-label="Obrigatório"><?= $r['obrigatorio'] ? 'Sim' : 'Não' ?></td>
            <td data-label="Qtd. mín."><?= (int) $r['quantidade_minima'] ?></td>
            <td data-label="Status">
              <span class="badge <?= $r['status'] === 'ativo' ? 'badge-verde' : 'badge-cinza' ?>"><?= $r['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?></span>
            </td>
            <td data-label="Ações" data-actions>
              <div class="acoes ta-r">
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/requisitos/<?= $r['id'] ?>/status">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-outline btn-sm"><?= $r['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?></button>
                </form>
                <form class="inline" method="POST" action="<?= Security::esc(APP_URL) ?>/admin/requisitos/<?= $r['id'] ?>/excluir">
                  <?= Security::csrfField() ?>
                  <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remover este requisito?">
                    <?= Icone::svg('trash') ?>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
