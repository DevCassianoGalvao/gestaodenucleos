// Chamada sem internet. Roda em todas as telas de quem dá aula e na página "Sem internet".
// No celular ficam só: turmas e aulas próximas (chamada_dados) e chamadas por enviar (chamada_fila).
(function () {
  'use strict';
  var script = document.currentScript, BASE = script.dataset.base, UID = Number(script.dataset.uid || 0), PAGINA = !!script.dataset.pagina;
  var API = BASE + '/api/chamada-offline';

  function ler(k, vazio) { try { return JSON.parse(localStorage.getItem(k)) || vazio; } catch (_) { return vazio; } }
  function gravar(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch (_) { return false; } }
  function el(tag, classe, texto) { var e = document.createElement(tag); if (classe) e.className = classe; if (texto != null) e.textContent = texto; return e; }
  function diaMes(d) { return d.slice(8) + '/' + d.slice(5, 7); }
  function dia(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function uuid() {
    var b = crypto.getRandomValues(new Uint8Array(16)); b[6] = b[6] & 15 | 64; b[8] = b[8] & 63 | 128;
    var h = Array.from(b, function (x) { return x.toString(16).padStart(2, '0'); }).join('');
    return h.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
  }
  function pedir(op, ms) {
    var c = new AbortController(), t = setTimeout(function () { c.abort(); }, ms || 15000);
    return fetch(API, Object.assign({ signal: c.signal, credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } }, op))
      .then(function (r) { return r.json().then(function (j) { return { codigo: r.status, j: j }; }); })
      .finally(function () { clearTimeout(t); });
  }
  function dono() { return UID || (ler('chamada_dados', {}).uid || 0); }
  function daFila() { return ler('chamada_fila', []).filter(function (i) { return i.uid === dono(); }); }

  // ── Baixar turmas e enviar o que está guardado ──────────────────────────
  function sincronizar(forcar) {
    var d = ler('chamada_dados', {}), fila = daFila().filter(function (i) { return !i.recusada; });
    if (!forcar && !fila.length && d.uid === UID && Date.now() - d.em < 300000) return Promise.resolve();
    return pedir().then(function (r) {
      if (r.codigo !== 200) return r.codigo === 401 && fila.length ? mostrarFila('Entre no sistema para enviar.') : null;
      r.j.em = Date.now();
      gravar('chamada_dados', r.j);
      UID = r.j.uid;
      return enviar(r.j.csrf);
    }).catch(function () {});
  }

  function enviar(csrf) {
    var tarefa = function () {
      var enviadas = 0;
      return daFila().filter(function (i) { return !i.recusada; }).reduce(function (p, item) {
        return p.then(function () {
          var f = new FormData();
          f.append('csrf_token', csrf);
          ['id_envio', 'nucleo_id', 'aula_prevista_id', 'data_aula', 'professor_id'].forEach(function (k) { f.append(k, item[k] || ''); });
          f.append('feito_em', Math.floor(item.feito_em / 1000));
          item.lista.forEach(function (x) { f.append('lista[]', x); });
          item.presentes.forEach(function (x) { f.append('presentes[]', x); });
          return pedir({ method: 'POST', body: f }, 30000).then(function (r) {
            if (r.codigo === 200 && r.j.ok) { enviadas++; mudar(item.id_envio, null); }
            else if (r.codigo === 422 && r.j.recusada) mudar(item.id_envio, r.j.recusada);
          });
        });
      }, Promise.resolve()).catch(function () {}).then(function () { depois(enviadas); });
    };
    // Duas abas abertas: uma envia, a outra espera.
    return navigator.locks ? navigator.locks.request('chamada_fila', tarefa) : tarefa();
  }
  function mudar(id, recusada) {
    gravar('chamada_fila', ler('chamada_fila', []).filter(function (i) {
      if (i.id_envio !== id) return true;
      if (recusada) i.recusada = recusada;
      return !!recusada;
    }));
  }
  function depois(n) {
    if (n) {
      var msg = n === 1 ? 'A chamada guardada no celular foi enviada.' : n + ' chamadas guardadas no celular foram enviadas.';
      if (!PAGINA && /\/professor\/(justificativas|dashboard|frequencia)$/.test(location.pathname)) {
        try { sessionStorage.setItem('chamada_msg', msg); } catch (_) {}
        location.reload(); return;
      }
      aviso(msg, 'success');
    }
    mostrarFila();
  }

  // ── Avisos na tela ──────────────────────────────────────────────────────
  function lugar() {
    if (PAGINA) return document.getElementById('offFila');
    var c = document.getElementById('avisoOffline');
    if (!c) { c = el('div', 'flash-wrap'); c.id = 'avisoOffline'; var m = document.querySelector('.page-content'); if (!m) return null; m.parentNode.insertBefore(c, m); }
    return c;
  }
  function aviso(texto, tipo) {
    var l = lugar(); if (!l) return;
    var a = el('div', 'alert alert-' + tipo + ' mb-2', null); a.setAttribute('role', 'status'); a.dataset.solto = '1'; a.appendChild(el('span', '', texto)); l.appendChild(a);
  }
  function mostrarFila(extra) {
    var l = lugar(), fila = daFila(); if (!l) return;
    l.querySelectorAll('[data-fila]').forEach(function (x) { x.remove(); });
    fila.forEach(function (i) {
      var a = el('div', 'alert alert-' + (i.recusada ? 'error' : 'warning') + ' mb-2'); a.dataset.fila = '1';
      a.appendChild(el('span', '', i.recusada
        ? 'A chamada de ' + diaMes(i.data_aula) + ', feita sem internet, não foi aceita. ' + i.recusada
        : 'Chamada de ' + diaMes(i.data_aula) + ' guardada neste celular (' + i.presentes.length + ' de ' + i.lista.length + ' presentes). ' + (extra || 'Ela é enviada sozinha quando a internet voltar.')));
      if (i.recusada) {
        var b = el('button', 'btn btn-outline btn-sm', 'Entendi'); b.type = 'button';
        b.addEventListener('click', function () { mudar(i.id_envio, null); mostrarFila(); }); a.appendChild(b);
      }
      l.appendChild(a);
    });
  }

  function guardar(item) {
    var fila = ler('chamada_fila', []);
    fila.push(Object.assign({ id_envio: uuid(), uid: dono(), feito_em: Date.now() }, item));
    return gravar('chamada_fila', fila);
  }

  // ── Tela normal de chamada: se o sinal cair na hora de salvar ───────────
  function telaDeChamada(form) {
    var livre = false;
    form.addEventListener('submit', function (e) {
      if (livre || e.defaultPrevented) return;
      e.preventDefault();
      var b = form.querySelector('button[type=submit]'), rotulo = b.innerHTML;
      b.disabled = true; b.textContent = 'Salvando…';
      pedir(null, 8000).then(function (r) { return r.codigo === 200; }, function () { return false; }).then(function (ok) {
        if (ok) { livre = true; form.submit(); return; }
        var sel = form.elements.aula_prevista_id, aula = sel ? Number(sel.value) : 0, prof = form.elements.professor_id;
        if (!aula && prof && !prof.value) { b.disabled = false; b.innerHTML = rotulo; window.avisar('Escolha o professor da aula.'); return; }
        var marc = Array.from(form.querySelectorAll('.aluno-check'));
        var foi = guardar({
          nucleo_id: Number(form.elements.nucleo_id.value), aula_prevista_id: aula, professor_id: !aula && prof ? prof.value : '',
          data_aula: aula ? sel.selectedOptions[0].dataset.data : form.elements.data_aula.value,
          lista: marc.map(function (c) { return Number(c.value); }), presentes: marc.filter(function (c) { return c.checked; }).map(function (c) { return Number(c.value); })
        });
        if (!foi) { b.disabled = false; b.innerHTML = rotulo; window.avisar('Sem internet, e este celular não deixou guardar. Não feche esta tela e tente de novo quando o sinal voltar.'); return; }
        b.textContent = 'Guardada no celular';
        mostrarFila(); window.scrollTo(0, 0);
        window.avisar('Sem internet agora. A chamada ficou guardada neste celular e é enviada sozinha quando você abrir o sistema com sinal.');
      });
    });
  }

  // ── Página "Sem internet" ───────────────────────────────────────────────
  function paginaOffline() {
    var d = ler('chamada_dados', {}), $ = function (id) { return document.getElementById(id); };
    $('offTentar').addEventListener('click', function () { if (/\/sem-internet$/.test(location.pathname)) location.href = BASE + '/'; else location.reload(); });
    function voltou() { return sincronizar(true).then(function () { return pedir(null, 8000); }).then(function () { $('offVoltou').hidden = false; $('offTentar').textContent = 'Continuar'; }).catch(function () {}); }
    window.addEventListener('online', voltou);
    if (navigator.onLine) voltou();
    mostrarFila();
    if (!d.uid || !d.nucleos || !d.nucleos.length) return;
    $('offTexto').textContent = 'Você ainda pode fazer a chamada. Ela fica guardada neste celular e é enviada quando o sinal voltar.';

    var nuc = $('offNucleo'), aulaSel = $('offAula'), lista = $('offLista');
    d.nucleos.forEach(function (n, i) { nuc.appendChild(new Option(n.nome, i)); });
    $('offCampoNucleo').hidden = d.nucleos.length < 2;
    function conta() { var c = lista.querySelectorAll('input'); $('offTotal').textContent = lista.querySelectorAll('input:checked').length + ' de ' + c.length + ' presentes'; }
    function monta() {
      var n = d.nucleos[nuc.value], agora = new Date(), hoje = dia(agora), limite = dia(new Date(agora.getFullYear(), agora.getMonth(), agora.getDate() - n.prazo));
      var guardadas = daFila().map(function (i) { return i.aula_prevista_id; });
      aulaSel.textContent = ''; lista.textContent = '';
      n.aulas.filter(function (a) {
        return a.data >= limite && new Date(a.data + 'T' + a.inicio).getTime() <= agora.getTime() + 900000 && guardadas.indexOf(Number(a.id)) < 0;
      }).reverse().forEach(function (a) {
        var o = new Option((a.data === hoje ? 'Hoje' : diaMes(a.data)) + ', ' + a.inicio + ' às ' + a.fim + (d.monitor ? ' · ' + a.professor : ''), a.id); o.dataset.data = a.data; aulaSel.appendChild(o);
      });
      var extra = n.aulas.some(function (a) { return a.data === hoje; }) || daFila().some(function (i) { return i.data_aula === hoje && i.nucleo_id === n.id; });
      if (!d.monitor && !extra) { var o = new Option('Hoje, aula fora do cronograma', 0); o.dataset.data = hoje; aulaSel.appendChild(o); }
      n.alunos.forEach(function (a) {
        var l = el('label', 'chamada-item'), c = el('input', 'aluno-check'), s = el('div', 'presence-indicator', 'Presente');
        c.type = 'checkbox'; c.checked = true; c.value = a.id;
        c.addEventListener('change', function () { s.textContent = c.checked ? 'Presente' : 'Ausente'; l.classList.toggle('is-absent', !c.checked); conta(); });
        l.append(c, el('div', 'avatar avatar-md', a.nome.charAt(0)), el('div', 'presence-name', a.nome), s); lista.appendChild(l);
      });
      conta();
      $('offForm').hidden = !aulaSel.options.length || !n.alunos.length;
      if (d.nucleos.length > 1) $('offForm').hidden = false;
      $('offForm').querySelector('.btn-primary').disabled = !aulaSel.options.length || !n.alunos.length;
      if (!aulaSel.options.length) aulaSel.appendChild(new Option('Nenhuma aula para lançar agora', ''));
    }
    nuc.addEventListener('change', monta);
    monta();
    $('offForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var marc = Array.from(lista.querySelectorAll('input')), o = aulaSel.selectedOptions[0];
      if (!guardar({ nucleo_id: d.nucleos[nuc.value].id, aula_prevista_id: Number(o.value), data_aula: o.dataset.data,
        lista: marc.map(function (c) { return Number(c.value); }), presentes: marc.filter(function (c) { return c.checked; }).map(function (c) { return Number(c.value); }) })) {
        alert('Este celular não deixou guardar a chamada. Anote no papel e lance quando tiver sinal.'); return;
      }
      mostrarFila(); monta(); window.scrollTo(0, 0);
      if (navigator.onLine) voltou();
    });
  }

  // ── Início ──────────────────────────────────────────────────────────────
  if (PAGINA) { paginaOffline(); return; }

  if ('serviceWorker' in navigator) navigator.serviceWorker.register(BASE + '/sw.js', { scope: BASE + '/' }).catch(function () {});
  try { var m = sessionStorage.getItem('chamada_msg'); if (m) { sessionStorage.removeItem('chamada_msg'); aviso(m, 'success'); } } catch (_) {}
  mostrarFila();
  sincronizar(/\/professor\/alunos/.test(location.pathname));
  window.addEventListener('online', function () { sincronizar(true); });
  var f = document.getElementById('formChamada'); if (f) telaDeChamada(f);

  // Ao sair, os nomes dos alunos saem do celular. A chamada por enviar continua guardada.
  document.querySelectorAll('a[href$="/logout"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var n = daFila().filter(function (i) { return !i.recusada; }).length, sair = function () { try { localStorage.removeItem('chamada_dados'); } catch (_) {} location.href = a.href; };
      e.preventDefault();
      if (n) window.confirmar('Há chamada guardada neste celular que ainda não foi enviada. Para enviar, entre de novo com a sua conta neste mesmo celular.', 'Sair', true, sair); else sair();
    });
  });
})();
