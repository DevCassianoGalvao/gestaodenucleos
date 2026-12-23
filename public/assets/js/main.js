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

  // Close sidebar on ESC
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  // Mostra o item ativo do menu mesmo quando ele fica no fim da lista.
  var ativo = document.querySelector('.sidebar-link.active');
  if (ativo) ativo.scrollIntoView({ block: 'nearest' });

  // Botões que ficam só com ícone ganham o nome como dica.
  document.querySelectorAll('td[data-actions] .btn-remover').forEach(function (b) { b.title = b.textContent.trim(); });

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

  // ── Confirm on destructive actions ───────────────────────────────────────
  document.addEventListener('click', function (e) {
    var target = e.target.closest('[data-confirm]');
    if (!target) return;
    var msg = target.getAttribute('data-confirm') || 'Tem certeza? Esta ação não pode ser desfeita.';
    if (!confirm(msg)) {
      e.preventDefault();
    }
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
    inp.addEventListener('change', function () { var m = erro(); if (m) alert(m); });
    inp.form.addEventListener('submit', function (e) { var m = erro(); if (m) { e.preventDefault(); alert(m); } });
  });

  // ── Relatório: quantas fotos estão marcadas ──────────────────────────────
  document.querySelectorAll('[data-escolha-fotos]').forEach(function (g) {
    var alvo = g.parentElement.querySelector('[data-conta-fotos]');
    function conta() { alvo.textContent = g.querySelectorAll('input:checked').length + ' marcada(s).'; }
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
