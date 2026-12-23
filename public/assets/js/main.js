/* Gestão de Núcleos — main.js */

(function () {
  'use strict';

  // ── Sidebar toggle (mobile) ────────────────────────────────────────────────
  var sidebar      = document.getElementById('sidebar');
  var overlay      = document.getElementById('sidebarOverlay');
  var toggleBtn    = document.getElementById('sidebarToggle');
  var mainContent  = document.getElementById('mainContent');

  function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('sidebar--open');
    overlay && overlay.classList.add('active');
    toggleBtn && toggleBtn.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('sidebar--open');
    overlay && overlay.classList.remove('active');
    toggleBtn && toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.contains('sidebar--open') ? closeSidebar() : openSidebar();
    });
  }

  if (overlay) {
    overlay.addEventListener('click', closeSidebar);
  }

  var fecharBtn = document.getElementById('sidebarFechar');
  if (fecharBtn) fecharBtn.addEventListener('click', closeSidebar);

  // Grupos do menu: abrem e fecham, e o aparelho lembra a escolha.
  // Com o menu recolhido (só no computador), as opções do grupo abrem ao lado.
  function guarda(chave, valor) { try { localStorage.setItem(chave, valor); } catch (_) {} }
  var raiz = document.documentElement, recolher = document.getElementById('sidebarRecolher'), telaLarga = matchMedia('(min-width: 861px)');
  var grupos = [].slice.call(document.querySelectorAll('.menu-grupo'));
  function ehMini() { return telaLarga.matches && raiz.classList.contains('menu-mini'); }
  function fechaVoo() {
    grupos.forEach(function (e) { if (e.classList.contains('voo')) { e.classList.remove('voo'); e.firstElementChild.setAttribute('aria-expanded', 'false'); } });
  }
  grupos.forEach(function (e) {
    var b = e.firstElementChild, itens = e.lastElementChild;
    e.dataset.aberto = b.getAttribute('aria-expanded');
    b.addEventListener('click', function () {
      if (ehMini()) {
        var abrir = !e.classList.contains('voo');
        fechaVoo();
        if (!abrir) return;
        e.classList.add('voo'); b.setAttribute('aria-expanded', 'true');
        itens.style.top = Math.max(8, Math.min(b.getBoundingClientRect().top, innerHeight - itens.offsetHeight - 8)) + 'px';
        return;
      }
      e.dataset.aberto = b.getAttribute('aria-expanded') !== 'true';
      b.setAttribute('aria-expanded', e.dataset.aberto);
      var g = {};
      grupos.forEach(function (x) { g[x.dataset.grupo] = x.dataset.aberto === 'true'; });
      guarda('menu_grupos', JSON.stringify(g));
    });
  });
  document.addEventListener('click', function (ev) { if (!ev.target.closest('.menu-grupo')) fechaVoo(); });
  document.addEventListener('keydown', function (ev) {
    var v = ev.key === 'Escape' && document.querySelector('.menu-grupo.voo');
    if (v) { fechaVoo(); v.firstElementChild.focus(); }
  });
  var navMenu = document.querySelector('.sidebar-nav');
  if (navMenu) navMenu.addEventListener('scroll', function (ev) { if (ev.target === navMenu) fechaVoo(); });

  function marcaMini() {
    var mini = ehMini();
    if (recolher) { recolher.setAttribute('aria-pressed', mini); recolher.lastElementChild.textContent = mini ? 'Abrir menu' : 'Recolher menu'; }
    grupos.forEach(function (e) { e.classList.remove('voo'); e.lastElementChild.style.top = ''; e.firstElementChild.setAttribute('aria-expanded', mini ? 'false' : e.dataset.aberto); });
  }
  if (recolher) recolher.addEventListener('click', function () {
    raiz.classList.add('menu-anima'); raiz.classList.toggle('menu-mini'); guarda('menu_mini', raiz.classList.contains('menu-mini') ? '1' : '0'); marcaMini();
  });
  telaLarga.addEventListener('change', marcaMini);
  marcaMini();

  // Close sidebar on ESC
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  // Mostra o item ativo do menu mesmo quando ele fica no fim da lista.
  var ativo = document.querySelector('.sidebar-link.active');
  if (ativo) ativo.scrollIntoView({ block: 'nearest' });

  // ── User menu dropdown ────────────────────────────────────────────────────
  var userMenuTrigger  = document.getElementById('userMenuTrigger');
  var userMenuDropdown = document.getElementById('userMenuDropdown');

  function openUserMenu() {
    if (!userMenuDropdown) return;
    userMenuDropdown.classList.add('active');
    userMenuDropdown.setAttribute('aria-hidden', 'false');
    userMenuTrigger && userMenuTrigger.setAttribute('aria-expanded', 'true');
  }

  function closeUserMenu() {
    if (!userMenuDropdown) return;
    userMenuDropdown.classList.remove('active');
    userMenuDropdown.setAttribute('aria-hidden', 'true');
    userMenuTrigger && userMenuTrigger.setAttribute('aria-expanded', 'false');
  }

  if (userMenuTrigger) {
    userMenuTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      userMenuDropdown.classList.contains('active') ? closeUserMenu() : openUserMenu();
    });
  }

  document.addEventListener('click', function (e) {
    if (userMenuDropdown && !userMenuDropdown.contains(e.target) && e.target !== userMenuTrigger) {
      closeUserMenu();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeUserMenu();
  });

  // ── Auto-hide flash alerts ────────────────────────────────────────────────
  document.querySelectorAll('[data-autohide]').forEach(function (el) {
    var delay = parseInt(el.getAttribute('data-autohide'), 10) || 5000;
    setTimeout(function () {
      el.style.transition = 'opacity .4s ease, transform .4s ease';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-4px)';
      setTimeout(function () {
        el.parentElement && el.parentElement.remove();
      }, 450);
    }, delay);
  });

  document.querySelectorAll('.alert-fechar').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('.flash-wrap').remove(); });
  });

  // ── Janela de confirmação e de aviso ─────────────────────────────────────
  var janela = document.getElementById('janela');
  function abreJanela(texto, rotulo, perigo, aoConfirmar) {
    if (!janela || !janela.showModal) { if (!aoConfirmar) alert(texto); else if (confirm(texto)) aoConfirmar(); return; }
    var ok = janela.querySelector('[data-ok]'), volta = janela.querySelector('[data-fechar]');
    janela.querySelector('p').textContent = texto;
    ok.textContent = rotulo; ok.className = 'btn ' + (perigo ? 'btn-perigo' : 'btn-primary');
    volta.hidden = !aoConfirmar;
    ok.onclick = function () { janela.close(); if (aoConfirmar) aoConfirmar(); };
    janela.showModal();
    (perigo ? volta : ok).focus();
  }
  window.avisar = function (texto) { abreJanela(texto, 'Entendi', false, null); };
  window.confirmar = abreJanela;
  document.querySelectorAll('dialog').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d || e.target.closest('[data-fechar]')) d.close(); });
  });

  document.addEventListener('click', function (e) {
    var alvo = e.target.closest('[data-confirm]');
    if (!alvo) return;
    if (alvo._confirmado) { alvo._confirmado = false; return; }
    e.preventDefault();
    var rotulo = alvo.textContent.trim() || alvo.title || 'Confirmar';
    abreJanela(alvo.getAttribute('data-confirm') || 'Tem certeza? Não dá para desfazer.', rotulo,
      /btn-remover|btn-danger|tom-erro/.test(alvo.className), function () { alvo._confirmado = true; alvo.click(); });
  });

  // ── Ajuda da tela, sem sair dela ─────────────────────────────────────────
  var botaoAjuda = document.getElementById('botaoAjuda'), gaveta = document.getElementById('gavetaAjuda');
  if (botaoAjuda && gaveta && gaveta.showModal) botaoAjuda.addEventListener('click', function (e) {
    if (e.ctrlKey || e.metaKey) return;
    e.preventDefault();
    var corpo = gaveta.querySelector('.gaveta-corpo');
    gaveta.showModal();
    if (corpo.dataset.pronto) return;
    corpo.textContent = 'Carregando…';
    fetch(botaoAjuda.href + (botaoAjuda.href.indexOf('?') < 0 ? '?' : '&') + 'trecho=1').then(function (r) { if (!r.ok || r.redirected) throw r; return r.text(); })
      .then(function (h) { corpo.innerHTML = h; corpo.dataset.pronto = '1'; })
      .catch(function () { corpo.innerHTML = '<p>Não foi possível carregar agora. Verifique a internet e tente de novo.</p>'; });
  });

  // ── Health bar animation on load ─────────────────────────────────────────
  document.querySelectorAll('.health-bar-fill').forEach(function (bar) {
    var targetWidth = bar.style.width;
    bar.style.width = '0%';
    requestAnimationFrame(function () {
      setTimeout(function () {
        bar.style.width = targetWidth;
      }, 120);
    });
  });

  // ── Campo extra só quando o select está em "0" (aula fora da lista) ───────
  document.querySelectorAll('[data-mostra-se-zero]').forEach(function (sel) {
    var alvo = document.getElementById(sel.getAttribute('data-mostra-se-zero'));
    function atualizar() { if (alvo) alvo.style.display = sel.value === '0' ? '' : 'none'; }
    sel.addEventListener('change', atualizar);
    atualizar();
  });

  // ── Fotos: avisa antes de enviar o que o servidor recusaria ──────────────
  document.querySelectorAll('input[type=file][data-max-total]').forEach(function (inp) {
    function mb(b) { return Math.floor(b / 1048576) + ' MB'; }
    function erro() {
      var total = 0, max = +inp.dataset.maxArquivo, fs = inp.files;
      if (fs.length > +inp.dataset.maxQtd) return 'Envie no máximo ' + inp.dataset.maxQtd + ' fotos por vez.';
      for (var i = 0; i < fs.length; i++) {
        if (fs[i].size > max) return 'A foto "' + fs[i].name + '" passa de ' + mb(max) + '.';
        total += fs[i].size;
      }
      return total > +inp.dataset.maxTotal * 0.98 ? 'As fotos somam mais de ' + mb(+inp.dataset.maxTotal) + '. Envie menos por vez.' : '';
    }
    inp.addEventListener('change', function () { var m = erro(); if (m) avisar(m); });
    inp.form.addEventListener('submit', function (e) { var m = erro(); if (m) { e.preventDefault(); avisar(m); } });
  });

  // ── Relatório: quantas fotos estão marcadas ──────────────────────────────
  document.querySelectorAll('[data-escolha-fotos]').forEach(function (g) {
    var alvo = g.parentElement.querySelector('[data-conta-fotos]');
    function conta() { var n = g.querySelectorAll('input:checked').length; alvo.textContent = n + (n === 1 ? ' marcada.' : ' marcadas.'); }
    g.addEventListener('change', conta); conta();
  });

  // ── Evita envio duplo em conexão lenta ───────────────────────────────────
  document.querySelectorAll('form[enctype]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var b = e.submitter || f.querySelector('button[type=submit]');
      setTimeout(function () {
        f.querySelectorAll('button[type=submit]').forEach(function (x) { x.disabled = true; });
        if (b) b.textContent = 'Enviando…';
      }, 0);
    });
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

})();
