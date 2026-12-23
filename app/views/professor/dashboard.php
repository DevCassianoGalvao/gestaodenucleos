<?php
$pageTitle  = 'Início';
$monitor    = $data['monitor'] ?? false;
$activePage = $monitor ? 'inicio_operacional' : 'dashboard';
$aulasParaLancar = $data['aulasParaLancar'] ?? [];

$nucleo       = $data['nucleo']       ?? null;
$stats        = $data['stats']        ?? [];
$ultimaChamada= $data['ultimaChamada']?? null;
$aniversariantes = $data['aniversariantes'] ?? [];

$diasSemana = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

ob_start();
?>

<div class="vitrine">
<div class="page-header">
  <h1 class="page-title">Olá, <?= Security::esc(explode(' ', Auth::user()['nome'])[0]) ?></h1>
  <p class="page-desc">
    <?php if ($nucleo): ?>
      <?= Security::esc($nucleo['nome']) ?> · <?= Security::esc($nucleo['projeto']) ?>
    <?php else: ?>
      Nenhum núcleo vinculado. Fale com a coordenação.
    <?php endif; ?>
  </p>
</div>

<?php require ROOT_PATH . '/app/views/components/seletor_nucleo.php'; ?>
<?php if ($nucleo): ?>
<!-- Atalhos -->
<div class="acoes-rapidas">
  <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia/nova" class="acao-rapida"><?= Icone::svg('list-checks') ?>Fazer chamada</a>
  <a href="<?= Security::esc(APP_URL) ?>/professor/atividades/nova" class="acao-rapida"><?= Icone::svg('camera') ?>Atividade e fotos</a>
  <button type="button" id="btnCheckin" class="acao-rapida"><?= Icone::svg('map-pin') ?><span>Registrar chegada</span></button>
  <?php if (!$monitor): ?>
  <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/novo" class="acao-rapida"><?= Icone::svg('user-plus') ?>Cadastrar aluno</a>
  <a href="<?= Security::esc(APP_URL) ?>/professor/alunos/convite" class="acao-rapida"><?= Icone::svg('link-simple') ?>Convidar alunos</a>
  <?php endif; ?>
</div>
<?php endif; ?>
</div>
<?php require ROOT_PATH . '/app/views/components/avisos.php'; ?>
<?php if ($nucleo): ?>
<div id="checkinMsg" class="mb-6" role="status" hidden></div>
<?php endif; ?>

<?php if (!$nucleo): ?>
  <div class="alert alert-warning">
    <?= Icone::svg('warning') ?>
    <span>Seu perfil ainda não foi vinculado a um núcleo. Fale com a coordenação.</span>
  </div>
<?php else: ?>

<?php if ($aulasParaLancar): ?>
<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Aulas aguardando chamada</h2></div>
  <div class="card-body corpo-lista">
    <?php foreach ($aulasParaLancar as $a): ?>
      <div class="linha-item">
        <div class="proxima-data">
        <div class="data-bloco"><b><?= date('d', strtotime($a['data'])) ?></b><small><?= $diasSemana[(int) date('w', strtotime($a['data']))] ?></small></div>
        <div>
          <div class="forte"><?= substr($a['horario_inicio'], 0, 5) ?> às <?= substr($a['horario_fim'], 0, 5) ?></div>
          <div class="text-sm text-muted">
            <?= $monitor ? Security::esc($a['professor_nome']) . ' · ' : '' ?>Prazo: até o fim do dia <?= date('d/m', strtotime($a['prazo_ate'])) ?>
          </div>
        </div>
        </div>
        <a href="<?= Security::esc(APP_URL) ?>/professor/frequencia/nova?nucleo=<?= $nucleo['id'] ?>&amp;aula=<?= $a['id'] ?>" class="btn btn-primary btn-sm">Fazer chamada</a>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>


<?php if ($mes = $data['mes'] ?? null):
  $metas = $data['metas'];
  $cards = [
    ['Inscritos', $mes['inscritos'], $metas['beneficiarios_nucleo'] ?? null, '', ''],
    ['Frequência no mês', $mes['frequencia'], $metas['frequencia_minima'] ?? null, '%', 'Nenhuma chamada este mês'],
    ['Aulas no mês', $mes['realizadas'], $metas['aulas_mes'] ?? null, '', ''],
  ]; ?>
<div class="card mb-6">
  <div class="card-header"><h2 class="card-title">Metas do núcleo</h2></div>
  <div class="card-body grid grid-3">
    <?php foreach ($cards as [$rot, $valor, $alvo, $un, $vazio]): $ok = $valor !== null && $alvo && $valor >= $alvo; ?>
      <div>
        <div class="text-sm text-muted"><?= $rot ?></div>
        <?php if ($valor === null): ?>
          <div class="forte mt-1"><?= $vazio ?></div>
        <?php else: ?>
          <div class="meta-valor"><?= $valor . $un ?><?php if ($alvo): ?> <span class="text-sm text-muted leve">de <?= Metas::fmt($alvo) . $un ?></span><?php endif; ?></div>
          <?php if ($alvo): ?><div class="health-bar-track"><div class="health-bar-fill" style="width:<?= min(100, round($valor / $alvo * 100)) ?>%"></div></div><?php endif; ?>
        <?php endif; ?>
        <?php if ($rot === 'Aulas no mês'): ?><div class="text-sm text-muted mt-1"><?= Texto::qtd((int) $mes['previstas'], 'prevista', 'previstas') ?> até hoje<?= $mes['sem_registro'] ? ', ' . $mes['sem_registro'] . ' sem registro' : '' ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Stat cards -->
<div class="grid grid-3 mb-6">

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('users') ?>Alunos no núcleo</div>
    <div class="stat-value"><?= $stats['total_alunos'] ?></div>
    <a href="<?= Security::esc(APP_URL) ?><?= $monitor ? '/alunos?nucleo=' . (int) $nucleo['id'] : '/professor/alunos' ?>" class="text-sm">Ver alunos</a>
  </div>

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('user-check') ?>Presentes na última aula</div>
    <div class="stat-value"><?= $stats['presentes_ultima'] ?></div>
    <?php if ($ultimaChamada): ?>
      <div class="text-sm text-muted"><?= date('d/m/Y', strtotime($ultimaChamada['data_aula'])) ?></div>
    <?php else: ?>
      <div class="text-sm text-muted">Nenhuma chamada ainda</div>
    <?php endif; ?>
  </div>

  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg('user-minus') ?>Alunos faltando</div>
    <div class="stat-value<?= $stats['alunos_faltosos'] > 0 ? ' tom-erro' : '' ?>"><?= $stats['alunos_faltosos'] ?></div>
    <?php if ($stats['alunos_faltosos']): ?><a href="<?= Security::esc(APP_URL) ?>/alunos/faltando?nucleo=<?= (int) $nucleo['id'] ?>" class="text-sm">Falar com as famílias</a>
    <?php else: ?><div class="text-sm text-muted">com 3 faltas seguidas ou mais</div><?php endif; ?>
  </div>

</div>

<script>
(function () {
  var CSRF_TOKEN = '<?= Security::esc(Security::csrfToken()) ?>';
  var CHECKIN_URL = '<?= Security::esc(APP_URL) ?>/api/checkin';

  var btn = document.getElementById('btnCheckin');
  var msg = document.getElementById('checkinMsg');
  var rotulo = btn.querySelector('span');

  var errorMessages = {
    1: 'O celular não deixou usar a localização. Permita nas configurações do navegador e tente de novo.',
    2: 'Não achamos sua localização. Ligue o GPS e tente de novo.',
    3: 'Demorou demais para achar sua localização. Tente em um lugar aberto.'
  };

  function showMsg(html, type) {
    msg.textContent = html;
    msg.className = 'mb-6 alert alert-' + type;
    msg.hidden = false;
  }

  function resetBtn() {
    btn.disabled = false;
    rotulo.textContent = 'Registrar chegada';
  }

  btn.addEventListener('click', function () {
    if (!navigator.geolocation) {
      showMsg('Este aparelho não informa a localização.', 'warning');
      return;
    }

    btn.disabled = true;
    rotulo.textContent = 'Obtendo localização…';
    msg.hidden = true;

    navigator.geolocation.getCurrentPosition(
      function (pos) {
        rotulo.textContent = 'Registrando…';

        var fd = new FormData();
        fd.append('csrf_token', CSRF_TOKEN);
        fd.append('nucleo_id', '<?= (int) $nucleo['id'] ?>');
        fd.append('lat', pos.coords.latitude);
        fd.append('lng', pos.coords.longitude);
        if (pos.coords.accuracy != null) fd.append('precisao', pos.coords.accuracy);

        fetch(CHECKIN_URL, { method: 'POST', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            resetBtn();
            if (!d.ok) {
              showMsg(d.error || 'Não foi possível registrar a chegada.', 'error');
              return;
            }
            var text = d.status === 'dentro_raio'
              ? 'Chegada registrada! Você está no local do núcleo.'
              : d.status === 'fora_raio'
                ? 'Chegada registrada, mas você está a mais de 200 metros do núcleo.'
                : 'Chegada registrada! A coordenação foi avisada.';
            var alertType = d.status === 'dentro_raio' ? 'success' : d.status === 'fora_raio' ? 'warning' : 'info';
            showMsg(text, alertType);
          })
          .catch(function () {
            resetBtn();
            showMsg('Erro de conexão. Tente novamente.', 'error');
          });
      },
      function (err) {
        resetBtn();
        showMsg(errorMessages[err.code] || 'Erro ao obter localização.', 'warning');
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });
})();
</script>

<!-- Aniversariantes -->
<?php if (!empty($aniversariantes)): ?>
<div class="alert alert-info mb-6" role="alert">
  <?= Icone::svg('cake') ?>
  <span>
    <strong>Aniversariantes este mês:</strong>
    <?= implode(', ', array_map(fn($a) => Security::esc(explode(' ', $a['nome'])[0]) . ' (' . date('d/m', strtotime($a['data_nascimento'])) . ')', $aniversariantes)) ?>
  </span>
</div>
<?php endif; ?>

<?php endif; ?>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
?>
