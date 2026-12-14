/* Budget Diário — pequenas interações. A app funciona sem isto; aqui só se torna mais prática. */
(function () {
  'use strict';

  // ---------- PWA: service worker (instalar no ecrã inicial, notificações)
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(function () {});
  }

  // ---------- formatação de euros (igual ao PHP)
  function eur(cents, signed) {
    var abs = Math.abs(cents) / 100;
    var txt = abs.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    var sign = signed ? (cents >= 0 ? '+' : '−') : (cents < 0 ? '−' : '');
    return sign + txt + ' €';
  }
  function parseEur(s) {
    s = String(s).replace(/[\s  €]/g, '');
    if (s === '') return null;
    if (s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.');
    var m = s.match(/^(\d{1,7})(?:\.(\d{1,2}))?$/);
    if (!m) return null;
    return parseInt(m[1], 10) * 100 + parseInt((m[2] || '0').padEnd(2, '0'), 10);
  }

  // ---------- confirmação (ex.: apagar um dia)
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
  });

  // ---------- auto-submit (ex.: escolher o ano nos relatórios)
  document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // ---------- Editar dia: diferença em tempo real
  var form = document.getElementById('form-dia');
  if (form) {
    var input = document.getElementById('valor');
    var budget = form.dataset.budget === '' ? null : parseInt(form.dataset.budget, 10);
    var base = parseInt(form.dataset.base, 10) || 0;
    var res = document.getElementById('resultado');

    var atualizar = function () {
      if (budget === null || !res) return;
      var v = parseEur(input.value);
      if (v === null) { res.hidden = true; document.getElementById('res-saldo').textContent = eur(base, true); return; }
      var diff = budget - v;
      res.hidden = false;
      res.className = 'resultado ' + (diff >= 0 ? 'pos' : 'neg');
      document.getElementById('res-valor').textContent = (diff >= 0 ? '▲ ' : '▼ ') + eur(diff, true);
      document.getElementById('res-txt').textContent = diff >= 0 ? 'abaixo do budget' : 'acima do budget';
      var s = base + diff;
      var el = document.getElementById('res-saldo');
      el.textContent = eur(s, true);
      el.className = 'num ' + (s >= 0 ? 'pos' : 'neg');
    };
    input.addEventListener('input', atualizar);
    atualizar();

    document.getElementById('btn-zero').addEventListener('click', function () {
      input.value = '0,00';
      atualizar();
      form.requestSubmit(form.querySelector('button[value="guardar"]'));
    });
  }

  // ---------- Teclado do PIN
  var fp = document.getElementById('form-pin');
  if (fp) {
    var len = parseInt(fp.dataset.len, 10) || 4;
    var pinInput = document.getElementById('pin-input');
    var pontos = fp.querySelectorAll('.ponto');
    var desenhar = function () {
      pontos.forEach(function (p, i) { p.classList.toggle('cheio', i < pinInput.value.length); });
      if (pinInput.value.length === len) fp.submit();
    };
    fp.addEventListener('click', function (e) {
      var t = e.target.closest('button');
      if (!t) return;
      if (t.hasAttribute('data-apagar')) pinInput.value = pinInput.value.slice(0, -1);
      else if (t.dataset.n !== undefined && pinInput.value.length < len) pinInput.value += t.dataset.n;
      desenhar();
    });
    // também funciona com o teclado do computador
    document.addEventListener('keydown', function (e) {
      if (/^\d$/.test(e.key) && pinInput.value.length < len) { pinInput.value += e.key; desenhar(); }
      else if (e.key === 'Backspace') { pinInput.value = pinInput.value.slice(0, -1); desenhar(); }
    });
  }

  // ---------- Notificações (Definições)
  var box = document.getElementById('push');
  if (box && box.dataset.key) {
    var estado = document.getElementById('push-estado');
    var bAtivar = document.getElementById('push-ativar');
    var bDesativar = document.getElementById('push-desativar');
    var bTestar = document.getElementById('push-testar');

    var api = function (dados) {
      return fetch('./?p=push', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF': box.dataset.csrf },
        body: JSON.stringify(dados),
        credentials: 'same-origin'
      }).then(function (r) { return r.json(); });
    };
    var chave = function (b64) {
      var pad = '='.repeat((4 - b64.length % 4) % 4);
      var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
      return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    };

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
      var ios = /iPhone|iPad/.test(navigator.userAgent) && !window.navigator.standalone;
      estado.textContent = ios
        ? 'No iPhone, primeiro adiciona a app ao ecrã inicial (Partilhar › Adicionar ao ecrã principal) e abre-a a partir daí.'
        : 'Este browser não suporta notificações.';
    } else if (!window.isSecureContext) {
      estado.textContent = 'As notificações só funcionam com https.';
    } else {
      navigator.serviceWorker.ready.then(function (reg) {
        var mostrar = function (sub) {
          bAtivar.hidden = !!sub;
          bDesativar.hidden = !sub;
          bTestar.hidden = !sub;
          estado.textContent = sub ? 'Ativas neste dispositivo.' : 'Desativadas neste dispositivo.';
        };
        reg.pushManager.getSubscription().then(mostrar);

        bAtivar.addEventListener('click', function () {
          Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') { estado.textContent = 'Permissão recusada. Ativa as notificações nas definições do telemóvel.'; return; }
            return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: chave(box.dataset.key) })
              .then(function (sub) { return api({ acao: 'ativar', subscription: sub.toJSON() }).then(function () { mostrar(sub); }); });
          }).catch(function () { estado.textContent = 'Não foi possível ativar. Tenta outra vez.'; });
        });
        bDesativar.addEventListener('click', function () {
          reg.pushManager.getSubscription().then(function (sub) {
            if (!sub) return mostrar(null);
            return api({ acao: 'desativar', endpoint: sub.endpoint }).then(function () { return sub.unsubscribe(); }).then(function () { mostrar(null); });
          });
        });
        bTestar.addEventListener('click', function () {
          estado.textContent = 'A enviar…';
          api({ acao: 'testar' }).then(function (r) {
            estado.textContent = r.ok ? 'Teste enviado. Deve aparecer daqui a pouco.' : 'O envio falhou. Confirma o email em src/config.php (VAPID_SUBJECT).';
          });
        });
      });
    }
  }
})();
