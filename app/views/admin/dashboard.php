<?php
$pageTitle  = 'Painel';
$activePage = 'dashboard';

$projetos   = $data['projetos']   ?? [];
$municipios = $data['municipios'] ?? [];

ob_start();
?>

<div class="vitrine vitrine-painel">
<div class="page-header">
  <div>
    <h1 class="page-title">Painel</h1>
    <p class="page-desc" id="periodoTexto">Situação dos núcleos no período</p>
  </div>

  <div id="filterBar" class="filter-bar">
    <select id="fPeriodo" class="form-control" aria-label="Período">
      <option value="mes_atual">Mês atual</option>
      <option value="3_meses">Últimos 3 meses</option>
      <option value="6_meses">Últimos 6 meses</option>
      <option value="ano_atual">Ano atual</option>
      <option value="personalizado">Personalizado</option>
    </select>
    <span id="customRange" class="filter-bar" hidden>
      <input type="date" id="fInicio" class="form-control" aria-label="Data inicial">
      <input type="date" id="fFim" class="form-control" aria-label="Data final">
    </span>
    <select id="fProjeto" class="form-control" style="max-width:210px" aria-label="Projeto">
      <option value="">Todos os projetos</option>
      <?php foreach ($projetos as $proj): ?>
        <option value="<?= $proj['id'] ?>"><?= Security::esc($proj['nome']) ?></option>
      <?php endforeach; ?>
    </select>
    <select id="fMunicipio" class="form-control" style="max-width:210px" aria-label="Município">
      <option value="">Todos os municípios</option>
      <?php foreach ($municipios as $m): ?>
        <option value="<?= Security::esc($m['municipio']) ?>" data-projeto="<?= $m['projeto_id'] ?>"><?= Security::esc($m['municipio']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="grid grid-4 carregando" id="painelNumeros">
  <?php foreach ([
    ['cardNucleos', 'map-pin',    'Núcleos ativos'],
    ['cardAlunos',  'users',      'Alunos ativos'],
    ['cardFreq',    'chart-line', 'Frequência média'],
    ['cardProfs',   'user-check', 'Professores com chamada'],
  ] as [$id, $icone, $rotulo]): ?>
  <div class="stat-card">
    <div class="stat-label"><?= Icone::svg($icone) ?><?= $rotulo ?></div>
    <div class="stat-value" id="<?= $id ?>">–</div>
    <div class="stat-sub" id="<?= $id ?>Sub">&nbsp;</div>
  </div>
  <?php endforeach; ?>
</div>
</div>

<div id="errorMsg" class="alert alert-error mb-4" role="alert" hidden><?= Icone::svg('warning-circle') ?><span>Não foi possível carregar os dados. Verifique a conexão e troque o período para tentar de novo.</span></div>

<div id="painelDados" class="carregando">

<?php ob_start(); ?>
<?php if ($passos = $data['passos'] ?? []): $feitos = count(array_filter(array_column($passos, 2))); ?>
<section class="card mb-6 vidro-claro">
  <div class="card-header"><h2 class="card-title">Primeiros passos</h2><span class="text-sm text-muted"><?= $feitos ?> de <?= count($passos) ?> prontos</span></div>
  <p class="card-body" style="padding-bottom:0">Já tem os dados em planilha, Word ou papel? <a href="<?= Security::esc(APP_URL) ?>/importar">Importe tudo de uma vez</a>.</p>
  <ol class="passos-iniciais">
    <?php foreach ($passos as [$nome, $url, $ok]): ?>
      <li<?= $ok ? ' class="feito"' : '' ?>><?= Icone::svg($ok ? 'check-circle' : 'circle') ?><?php if ($ok): ?><span><?= $nome ?></span><?php else: ?><a href="<?= Security::esc(APP_URL . $url) ?>"><?= $nome ?></a><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>
<?php $htmlPassos = ob_get_clean(); $noFim = ($feitos ?? 0) >= 4; // começo da montagem: passos primeiro; quase pronto: depois dos gráficos ?>
<?= $noFim ? '' : $htmlPassos ?>

<div class="painel">
  <section class="card c-8 vidro-claro">
    <div class="card-header">
      <div><h2 class="card-title">Frequência <span class="leve text-muted" id="graficoGrupo"></span></h2><p class="text-sm text-muted" id="graficoFrase"></p></div>
      <button type="button" class="btn btn-icone" id="btnTabela" aria-pressed="false" aria-label="Ver em tabela" title="Ver em tabela"><?= Icone::svg('table') ?></button>
    </div>
    <div class="card-body">
      <div class="grafico" id="grafico"></div>
      <ul class="legenda mt-2" id="graficoLegenda" aria-label="Cores dos pontos"><li><i class="verde"></i>75% ou mais</li><li><i class="amarelo"></i>50 a 74%</li><li><i class="vermelho"></i>menos de 50%</li></ul>
      <div class="table-wrap" id="graficoTabela" hidden><table><thead><tr><th>Data</th><th class="ta-r">Aulas</th><th class="ta-r">Presenças</th><th class="ta-r">Frequência</th></tr></thead><tbody></tbody></table></div>
    </div>
  </section>

  <section class="card c-4 vidro-claro">
    <div class="card-header"><h2 class="card-title">Situação das aulas</h2><span class="text-sm text-muted" id="aulasTotal"></span></div>
    <div class="card-body" id="aulasSituacao"></div>
  </section>
</div>

<?= $noFim ? $htmlPassos : '' ?>
<div class="painel painel-lista">
  <div class="c-8 pilha">
  <section class="card">
    <div class="card-header"><h2 class="card-title">Núcleos <span id="rankingTotal" class="text-sm text-muted leve"></span></h2>
      <ul class="legenda" aria-label="Cores da frequência"><li><i class="verde"></i>75% ou mais</li><li><i class="amarelo"></i>50 a 74%</li><li><i class="vermelho"></i>menos de 50%</li></ul></div>
    <div class="table-wrap">
      <table id="rankingTable" class="responsive-table">
        <thead>
          <tr>
            <?php foreach (['nome' => 'Núcleo', '' => 'Professores', 'total_alunos' => 'Alunos', 'freq_media' => 'Frequência'] as $col => $rotulo): ?>
              <?php if ($col): ?>
                <th class="sortable <?= $col === 'total_alunos' ? 'ta-r' : '' ?>" data-col="<?= $col ?>"><button type="button"><?= $rotulo ?><?= Icone::svg('arrow-down') ?></button></th>
              <?php else: ?><th><?= $rotulo ?></th><?php endif; ?>
            <?php endforeach; ?>
            <th class="ta-r">Variação</th>
          </tr>
        </thead>
        <tbody id="rankingBody"><tr><td colspan="5" class="vazio">Carregando…</td></tr></tbody>
      </table>
    </div>
  </section>
    <section class="card">
      <div class="card-header"><h2 class="card-title">Destaques do período</h2></div>
      <div class="card-body corpo-lista destaques" id="destaques"></div>
    </section>
  </div>

  <div class="c-4 pilha">
    <?php require ROOT_PATH . '/app/views/components/avisos.php'; ?>
<?php require ROOT_PATH . '/app/views/components/alertas.php'; ?>
  </div>
</div>

</div>

<script>
(function () {
  'use strict';

  var API_BASE = '<?= Security::esc(APP_URL) ?>';
  var ICONES = <?= json_encode([
      'sobe' => Icone::svg('arrow-up'), 'desce' => Icone::svg('arrow-down'),
      'nucleo' => Icone::svg('map-pin'), 'professor' => Icone::svg('user'), 'aluno' => Icone::svg('user'),
  ], JSON_HEX_TAG) ?>;
  var sortState = { col: 'freq_media', dir: 'desc' };
  var debounceTimer = null, pedido = 0, ultima = null;
  var STORE_KEY = 'dash_filters_v1';
  var MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

  function sel(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function num(n) { return Number(n || 0).toLocaleString('pt-BR'); }
  function dm(iso) { return iso.slice(8, 10) + '/' + iso.slice(5, 7); }
  function rotulo(iso, grupo) { return grupo === 'mes' ? MESES[+iso.slice(5, 7) - 1] + '/' + iso.slice(2, 4) : dm(iso); }
  function variacao(v, completo) {
    if (v == null) return '<span class="text-muted">–</span>';
    v = Number(v);
    if (!v) return '<span class="variacao">estável</span>';
    return '<span class="variacao ' + (v > 0 ? 'sobe' : 'desce') + '">' + (v > 0 ? ICONES.sobe : ICONES.desce) + Math.abs(v) + ' ' + (Math.abs(v) === 1 ? 'ponto' : 'pontos') + (completo ? (v > 0 ? ' a mais' : ' a menos') : '') + '</span>';
  }

  // ── Filtros ───────────────────────────────────────────────────────────────
  function getParams(extra) {
    var p = { periodo: sel('fPeriodo').value, projeto_id: sel('fProjeto').value, municipio: sel('fMunicipio').value };
    if (p.periodo === 'personalizado') { p.data_inicio = sel('fInicio').value; p.data_fim = sel('fFim').value; }
    return Object.assign(p, extra || {});
  }
  function buildQS(extra) {
    var p = getParams(extra);
    return Object.keys(p).filter(function (k) { return p[k]; }).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(p[k]); }).join('&');
  }
  function saveFilters() { try { sessionStorage.setItem(STORE_KEY, JSON.stringify(getParams())); } catch (_) {} }
  function restoreFilters() {
    try {
      var s = JSON.parse(sessionStorage.getItem(STORE_KEY) || '{}');
      if (s.periodo)     sel('fPeriodo').value = s.periodo;
      if (s.data_inicio) sel('fInicio').value  = s.data_inicio;
      if (s.data_fim)    sel('fFim').value     = s.data_fim;
      if (s.projeto_id)  sel('fProjeto').value = s.projeto_id;
      if (s.municipio)   sel('fMunicipio').value = s.municipio;
    } catch (_) {}
    toggleCustomRange(); filterMunicipios();
  }
  function toggleCustomRange() { sel('customRange').hidden = sel('fPeriodo').value !== 'personalizado'; }
  function filterMunicipios() {
    var proj = sel('fProjeto').value, m = sel('fMunicipio');
    Array.from(m.options).forEach(function (o) { if (o.value) o.hidden = !!proj && o.dataset.projeto !== proj; });
    if (m.selectedOptions[0] && m.selectedOptions[0].hidden) m.value = '';
  }

  // ── Carga ─────────────────────────────────────────────────────────────────
  function busca(rota, qs) {
    return fetch(API_BASE + '/api/dashboard/' + rota + '?' + qs).then(function (r) { if (!r.ok) throw r; return r.json(); });
  }
  function qsRanking() { return buildQS({ ordem: sortState.col, direcao: sortState.dir }); }
  function fetchAll() {
    var meu = ++pedido, qs = buildQS();
    saveFilters();
    [sel('painelDados'), sel('painelNumeros')].forEach(function (e) { e.classList.add('ativo'); });
    Promise.all([busca('resumo', qs), busca('evolucao', qs), busca('destaques', qs), busca('ranking', qsRanking())]).then(function (r) {
      if (meu !== pedido) return;
      sel('errorMsg').hidden = true;
      renderResumo(r[0]); renderEvolucao(r[1]); renderDestaques(r[2]); renderRanking(r[3]);
    }).catch(function () { if (meu === pedido) sel('errorMsg').hidden = false; })
      .then(function () { if (meu === pedido) [sel('painelDados'), sel('painelNumeros')].forEach(function (e) { e.classList.remove('ativo'); }); });
  }

  // ── Indicadores ───────────────────────────────────────────────────────────
  function renderResumo(d) {
    sel('cardNucleos').textContent = num(d.total_nucleos);
    sel('cardAlunos').textContent  = num(d.total_alunos);
    sel('cardFreq').textContent    = d.media_freq != null ? d.media_freq + '%' : '–';
    sel('cardProfs').textContent   = num(d.prof_em_dia);
    sel('cardNucleosSub').textContent = 'em funcionamento hoje';
    sel('cardAlunosSub').textContent  = d.total_nucleos ? 'média de ' + num(Math.round(d.total_alunos / d.total_nucleos)) + ' por núcleo' : '';
    var dez = Math.round(d.media_freq / 10);
    sel('graficoFrase').textContent = d.media_freq == null ? '' : dez === 10 ? 'Em média, quase todos os alunos foram às aulas.' : 'Em média, de cada 10 alunos, ' + dez + (dez === 1 ? ' foi' : ' foram') + ' às aulas.';
    sel('cardFreqSub').innerHTML = d.media_freq == null ? 'nenhuma chamada no período'
      : d.freq_anterior == null ? 'sem período anterior para comparar'
      : d.media_freq === d.freq_anterior ? 'igual ao período anterior'
      : variacao(d.media_freq - d.freq_anterior, true) + ' que no período anterior';
    sel('cardProfsSub').textContent = 'de ' + num(d.total_profs) + ' no período';
  }

  // ── Gráfico de frequência ─────────────────────────────────────────────────
  function renderEvolucao(d) {
    ultima = d;
    sel('periodoTexto').textContent = 'De ' + dm(d.inicio) + '/' + d.inicio.slice(0, 4) + ' a ' + dm(d.fim) + '/' + d.fim.slice(0, 4);
    sel('graficoGrupo').textContent = { dia: 'por dia de aula', semana: 'por semana', mes: 'por mês' }[d.grupo];
    sel('graficoTabela').querySelector('tbody').innerHTML = d.pontos.map(function (p) {
      return '<tr><td>' + rotulo(p.data, d.grupo) + '</td><td class="ta-r">' + p.aulas + '</td><td class="ta-r">' + p.presentes + ' de ' + p.total + '</td><td class="ta-r">' + p.freq + '%</td></tr>';
    }).join('');
    desenha();
    renderAulas(d.aulas);
  }

  // Curva suave que nunca passa dos pontos (interpolação monótona): não inventa picos entre duas aulas.
  function curva(p) {
    var n = p.length, d = [], m = [], i, s = 'M' + p[0][0].toFixed(1) + ' ' + p[0][1].toFixed(1);
    if (n < 2) return s;
    for (i = 0; i < n - 1; i++) d[i] = (p[i + 1][1] - p[i][1]) / ((p[i + 1][0] - p[i][0]) || 1);
    m[0] = d[0]; m[n - 1] = d[n - 2];
    for (i = 1; i < n - 1; i++) m[i] = d[i - 1] * d[i] <= 0 ? 0 : 2 * d[i - 1] * d[i] / (d[i - 1] + d[i]);
    for (i = 0; i < n - 1; i++) {
      var h = (p[i + 1][0] - p[i][0]) / 3;
      s += 'C' + [p[i][0] + h, p[i][1] + m[i] * h, p[i + 1][0] - h, p[i + 1][1] - m[i + 1] * h, p[i + 1][0], p[i + 1][1]].map(function (v) { return v.toFixed(1); }).join(' ');
    }
    return s;
  }

  // Mesmas cores da lista de núcleos.
  function corFreq(v) { return v >= 75 ? '#1E8A50' : v >= 50 ? '#D99A00' : '#C8372D'; }

  function desenha() {
    var el = sel('grafico'), d = ultima, pts = d ? d.pontos : [];
    el.textContent = '';
    sel('graficoLegenda').hidden = !pts.length || pts.length > 16 || el.hidden;
    if (!pts.length) { el.innerHTML = '<div class="vazio">Nenhuma chamada registrada neste período.</div>'; return; }
    var W = el.clientWidth, H = el.clientHeight, e = 38, dir = 34, topo = 14, base = H - 26;
    if (!W) return;
    var t0 = Date.parse(pts[0].data), t1 = Date.parse(pts[pts.length - 1].data);
    function x(p) { return t1 === t0 ? (e + W - dir) / 2 : e + 8 + (Date.parse(p.data) - t0) / (t1 - t0) * (W - dir - e - 8); }
    function y(v) { return base - v / 100 * (base - topo); }
    var s = '';
    [0, 25, 50, 75, 100].forEach(function (v) {
      s += '<line x1="' + e + '" x2="' + W + '" y1="' + y(v) + '" y2="' + y(v) + '" stroke="' + (v ? '#DCE4EF' : '#B4C0D0') + '"' + (v ? ' stroke-dasharray="2 5"' : '') + '/><text x="' + (e - 8) + '" y="' + (y(v) + 4) + '" text-anchor="end">' + v + '%</text>';
    });
    var linha = curva(pts.map(function (p) { return [x(p), y(p.freq)]; }));
    s = '<defs><linearGradient id="gFreq" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#2458A6" stop-opacity=".34"/><stop offset=".7" stop-color="#6E9BD8" stop-opacity=".12"/><stop offset="1" stop-color="#6E9BD8" stop-opacity="0"/></linearGradient></defs>' + s;
    if (pts.length > 1) s += '<path d="' + linha + 'L' + x(pts[pts.length - 1]) + ' ' + base + 'L' + x(pts[0]) + ' ' + base + 'Z" fill="url(#gFreq)"/><path d="' + linha + '" fill="none" stroke="#2458A6" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
    var livre = -99;
    pts.forEach(function (p) {
      var px = x(p);
      if (px - livre > 52) { s += '<text x="' + px + '" y="' + (H - 6) + '" text-anchor="middle">' + rotulo(p.data, d.grupo) + '</text>'; livre = px; }
      if (pts.length <= 16) s += '<circle cx="' + px + '" cy="' + y(p.freq) + '" r="5" fill="' + corFreq(p.freq) + '" stroke="#fff" stroke-width="2"/>';
    });
    var u = pts[pts.length - 1];
    s += '<circle cx="' + x(u) + '" cy="' + y(u.freq) + '" r="11" fill="' + corFreq(u.freq) + '" fill-opacity=".16"/><circle cx="' + x(u) + '" cy="' + y(u.freq) + '" r="6" fill="' + corFreq(u.freq) + '" stroke="#fff" stroke-width="2"/>';
    s += '<text class="valor" x="' + x(u) + '" y="' + (y(u.freq) < topo + 16 ? y(u.freq) + 26 : y(u.freq) - 16) + '" text-anchor="middle">' + u.freq + '%</text>';
    s += '<g class="mira" visibility="hidden"><line y1="' + topo + '" y2="' + base + '" stroke="#9DA8B8"/><circle r="5" fill="#2458A6" stroke="#fff" stroke-width="2"/></g>';
    el.innerHTML = '<svg role="img" tabindex="0" aria-label="Frequência no período: de ' + pts[0].freq + '% a ' + u.freq + '%. Use as setas para percorrer.">' + s + '</svg><div class="dica" hidden><b></b><div></div><div></div></div>';

    var svg = el.firstChild, dica = el.lastChild, mira = svg.querySelector('.mira'), atual = pts.length - 1;
    function mostra(i) {
      atual = i;
      var p = pts[i], px = x(p);
      mira.setAttribute('visibility', 'visible');
      mira.firstChild.setAttribute('x1', px); mira.firstChild.setAttribute('x2', px);
      mira.lastChild.setAttribute('cx', px); mira.lastChild.setAttribute('cy', y(p.freq)); mira.lastChild.setAttribute('fill', corFreq(p.freq));
      dica.children[0].textContent = p.freq + '%';
      dica.children[1].textContent = (d.grupo === 'semana' ? 'Semana de ' : '') + rotulo(p.data, d.grupo);
      dica.children[2].textContent = p.presentes + ' de ' + p.total + ' presenças, ' + p.aulas + (p.aulas === 1 ? ' aula' : ' aulas');
      dica.hidden = false;
      dica.style.left = Math.max(0, Math.min(W - dica.offsetWidth, px > W / 2 ? px - dica.offsetWidth - 14 : px + 14)) + 'px';
      dica.style.top = Math.max(0, y(p.freq) - dica.offsetHeight / 2) + 'px';
    }
    function some() { mira.setAttribute('visibility', 'hidden'); dica.hidden = true; }
    svg.addEventListener('pointermove', function (ev) {
      var mx = ev.clientX - svg.getBoundingClientRect().left, melhor = 0;
      pts.forEach(function (p, i) { if (Math.abs(x(p) - mx) < Math.abs(x(pts[melhor]) - mx)) melhor = i; });
      mostra(melhor);
    });
    svg.addEventListener('pointerleave', some);
    svg.addEventListener('focus', function () { mostra(atual); });
    svg.addEventListener('blur', some);
    svg.addEventListener('keydown', function (ev) {
      var passo = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
      if (passo) { ev.preventDefault(); mostra(Math.max(0, Math.min(pts.length - 1, atual + passo))); }
    });
  }

  // ── Situação das aulas ────────────────────────────────────────────────────
  var SITUACOES = [
    ['realizada', 'Realizadas', '#1E8A50'],
    ['justificada', 'Justificadas', '#E0A100'],
    ['justificativa_pendente', 'Falta justificar', '#7A4FB5'],
    ['sem_registro', 'Sem registro', '#C8372D'],
    ['prevista', 'A realizar', '#5B8FD9'],
    ['cancelada', 'Canceladas', '#9AA4B2'],
  ];
  // Leva à lista de aulas daquela situação, no mesmo período e projeto.
  var VE_AULAS = <?= json_encode(Permissao::has((int) Auth::id(), 'aulas.visualizar')) ?>;
  function linkAulas(chave) {
    if (!VE_AULAS || !ultima || sel('fMunicipio').value) return '';
    var hoje = '<?= date('Y-m-d') ?>', ontem = '<?= date('Y-m-d', strtotime('-1 day')) ?>', ini = ultima.inicio, fim = ultima.fim;
    if (chave === 'sem_registro') fim = fim < ontem ? fim : ontem;
    if (chave === 'prevista') ini = ini > hoje ? ini : hoje;
    return API_BASE + '/admin/aulas?status=' + (chave === 'sem_registro' ? 'prevista' : chave) + '&data_inicio=' + ini + '&data_fim=' + fim + '&projeto_id=' + sel('fProjeto').value;
  }
  function renderAulas(a) {
    var total = SITUACOES.reduce(function (s, x) { return s + (a[x[0]] || 0); }, 0);
    sel('aulasTotal').textContent = total ? num(total) + (total === 1 ? ' aula' : ' aulas') : '';
    if (!total) { sel('aulasSituacao').innerHTML = '<div class="vazio">Nenhuma aula no cronograma deste período.</div>'; return; }
    var tem = SITUACOES.filter(function (x) { return a[x[0]]; }), volta = 2 * Math.PI * 54, onde = 0, folga = tem.length > 1 ? 3 : 0;
    var arcos = tem.map(function (x) {
      var tam = a[x[0]] / total * volta, arco = '<circle cx="70" cy="70" r="54" stroke="' + x[2] + '" stroke-dasharray="' + Math.max(1, tam - folga).toFixed(2) + ' ' + volta.toFixed(2) + '" stroke-dashoffset="' + (-onde).toFixed(2) + '"/>';
      onde += tam; return arco;
    }).join('');
    sel('aulasSituacao').innerHTML = '<div class="rosca"><svg viewBox="0 0 140 140" aria-hidden="true"><g fill="none" stroke-width="17" transform="rotate(-90 70 70)">' + arcos + '</g></svg>' +
      '<div class="rosca-centro"><b>' + Math.round((a.realizada || 0) / total * 100) + '%</b><span>realizadas</span></div></div>' +
      '<ul class="partes">' + tem.map(function (x) {
        var url = linkAulas(x[0]), miolo = '<i style="background:' + x[2] + '"></i><span>' + x[1] + '</span><b>' + num(a[x[0]]) + '</b><span>' + Math.round(a[x[0]] / total * 100) + '%</span>';
        return '<li>' + (url ? '<a href="' + esc(url) + '">' + miolo + '</a>' : '<div>' + miolo + '</div>') + '</li>';
      }).join('') + '</ul>';
  }

  // ── Destaques ─────────────────────────────────────────────────────────────
  function renderDestaques(d) {
    function itens(lado, filtro) {
      return [['nucleo', 'Núcleo', 'freq', '%'], ['professor', 'Professor(a)', 'score', ' pontos'], ['aluno', 'Aluno(a)', 'freq', '%']].map(function (c) {
        var i = d[lado + '_' + c[0]];
        if (!i || !filtro(i, c)) return '';
        var foto = i.foto ? '<img class="avatar" src="' + API_BASE + '/uploads/' + esc(i.foto) + '" alt="">' : '<span class="avatar">' + ICONES[c[0]] + '</span>';
        return '<div class="linha-item"><div class="flex items-center gap-3 cresce">' + foto + '<div class="cresce"><div class="forte">' + esc(i.nome) + '</div><div class="text-sm text-muted">' + c[1] + ', ' + esc(i.nucleo || i.projeto) + '</div></div></div>' +
          '<div class="ta-r"' + (c[2] === 'score' ? ' title="Pontuação de 0 a 100: 60% frequência e 40% alunos alcançados"' : '') + '><b>' + esc(i[c[2]]) + c[3] + '</b>' + (i.delta ? '<div class="text-sm">' + variacao(i.delta) + '</div>' : '') + '</div></div>';
      }).join('');
    }
    var bons = itens('melhor', function () { return true; });
    // Só pede atenção o que está abaixo de 75 e não é o próprio destaque positivo.
    var ruins = itens('pior', function (i, c) { return +i[c[2]] < 75 && i.id !== (d['melhor_' + c[0]] || {}).id; });
    sel('destaques').innerHTML = !bons ? '<div class="vazio">Aparecem quando houver chamadas no período.</div>'
      : '<div><h3 class="grupo-destaque">Maior frequência</h3>' + bons + '</div>' + (ruins ? '<div><h3 class="grupo-destaque">Precisa de atenção</h3>' + ruins + '</div>' : '');
  }

  // ── Tabela de núcleos ─────────────────────────────────────────────────────
  function renderRanking(rows) {
    sel('rankingTotal').textContent = rows.length + (rows.length === 1 ? ' núcleo' : ' núcleos');
    sel('rankingBody').innerHTML = !rows.length ? '<tr><td colspan="5" class="vazio">Nenhum núcleo ativo com estes filtros.</td></tr>' : rows.map(function (r) {
      var f = r.freq_media, nivel = f == null || f >= 75 ? 'verde' : f >= 50 ? 'amarelo' : 'vermelho';
      return '<tr><td data-label="Núcleo" data-primary><div>' + esc(r.nome) + '</div><div class="text-sm text-muted leve">' + esc(r.municipio) + ', ' + esc(r.projeto) + '</div></td>' +
        '<td data-label="Professores">' + (r.professor ? esc(r.professor) : '<span class="text-muted">Sem professor</span>') + '</td>' +
        '<td data-label="Alunos" class="ta-r">' + num(r.total_alunos) + '</td>' +
        '<td data-label="Frequência">' + (f == null ? '<span class="text-muted">Sem chamadas</span>' : '<div class="barra-celula"><div class="health-bar"><div class="health-bar-fill ' + nivel + '" style="width:' + Number(f) + '%"></div></div><b>' + Number(f) + '%</b></div>') + '</td>' +
        '<td data-label="Variação" class="ta-r">' + variacao(r.variacao) + '</td></tr>';
    }).join('');
  }
  function marcaOrdem() {
    document.querySelectorAll('#rankingTable .sortable').forEach(function (th) {
      if (th.dataset.col === sortState.col) th.setAttribute('aria-sort', sortState.dir === 'asc' ? 'ascending' : 'descending');
      else th.removeAttribute('aria-sort');
    });
  }
  document.querySelectorAll('#rankingTable .sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.col;
      sortState = { col: col, dir: sortState.col === col ? (sortState.dir === 'desc' ? 'asc' : 'desc') : (col === 'nome' ? 'asc' : 'desc') };
      marcaOrdem();
      busca('ranking', qsRanking()).then(renderRanking).catch(function () { sel('errorMsg').hidden = false; });
    });
  });

  // ── Eventos ───────────────────────────────────────────────────────────────
  sel('fPeriodo').addEventListener('change', toggleCustomRange);
  sel('fProjeto').addEventListener('change', filterMunicipios);
  ['fPeriodo', 'fProjeto', 'fMunicipio', 'fInicio', 'fFim'].forEach(function (id) {
    sel(id).addEventListener('change', function () { clearTimeout(debounceTimer); debounceTimer = setTimeout(fetchAll, 250); });
  });
  sel('btnTabela').addEventListener('click', function () {
    var tabela = sel('graficoTabela').hidden;
    sel('graficoTabela').hidden = !tabela; sel('grafico').hidden = tabela;
    sel('graficoLegenda').hidden = tabela || !ultima || !ultima.pontos.length || ultima.pontos.length > 16;
    this.setAttribute('aria-pressed', tabela);
    if (!tabela) desenha();
  });
  new ResizeObserver(function () { if (ultima && !sel('grafico').hidden) desenha(); }).observe(sel('grafico'));

  marcaOrdem();
  restoreFilters();
  fetchAll();
})();
</script>

<?php
$content = ob_get_clean();
require_once ROOT_PATH . '/app/views/layouts/app.php';
