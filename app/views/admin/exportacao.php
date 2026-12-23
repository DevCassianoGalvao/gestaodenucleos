<?php
$pageTitle  = 'Baixar lista de alunos';
$activePage = 'exportacao';

$projetos = $projetos ?? [];
$nucleos  = $nucleos  ?? [];

ob_start();
?>

<div class="page-header">
  <h1 class="page-title">Baixar lista de alunos</h1>
  <p class="page-desc">Planilha para abrir no Excel. Escolha os filtros ou deixe em branco para trazer todos.</p>
</div>

<div class="responsive-split">

  <!-- Filter form -->
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Filtros</h2>
    </div>
    <div class="card-body">
      <form method="GET" action="<?= Security::esc(APP_URL) ?>/admin/exportacao/download" id="exportForm">

        <div class="form-group">
          <label class="form-label" for="projeto_id">Projeto</label>
          <select id="projeto_id" name="projeto_id" class="form-control" id="filterProjeto">
            <option value="">Todos os projetos</option>
            <?php foreach ($projetos as $p): ?>
              <option value="<?= $p['id'] ?>"><?= Security::esc($p['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="nucleo_id">Núcleo</label>
          <select id="nucleo_id" name="nucleo_id" class="form-control" id="filterNucleo">
            <option value="">Todos os núcleos</option>
            <?php foreach ($nucleos as $n): ?>
              <option value="<?= $n['id'] ?>" data-projeto="<?= $n['projeto'] ?>">
                <?= Security::esc($n['projeto'] . ' — ' . $n['nome']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="municipio">Município</label>
          <input type="text" id="municipio" name="municipio" class="form-control"
                 placeholder="Ex: Nova Friburgo">
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="nasc_min">Nascimento a partir de</label>
            <input type="date" id="nasc_min" name="nasc_min" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="nasc_max">Nascimento até</label>
            <input type="date" id="nasc_max" name="nasc_max" class="form-control">
          </div>
        </div>

        <div class="form-group">
          <label class="opcao">
            <input type="checkbox" name="aniversariantes" value="1">
            <span class="form-label m-0">Apenas aniversariantes do mês atual</span>
          </label>
        </div>

        <hr class="divider">

        <button type="submit" class="btn btn-primary btn-full">
          <?= Icone::svg('download-simple') ?>
          Baixar planilha .xlsx
        </button>

      </form>
    </div>
  </div>

  <!-- Info panel -->
  <div class="pilha">
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">O que vem na planilha</h2>
      </div>
      <div class="card-body">
        <ul class="lista-check">
          <?php foreach (['Nome','E-mail','Telefone','WhatsApp','Endereço','Cidade','CEP','Data de nascimento','Núcleo','Município','Projeto','Status','Data de cadastro'] as $f): ?>
            <li>
              <?= Icone::svg('check') ?>
              <?= Security::esc($f) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="alert alert-info text-sm">
      <?= Icone::svg('info') ?>
      <span>O sistema guarda quem baixou e quando.</span>
    </div>
  </div>

</div>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
