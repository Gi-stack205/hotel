(function () {
  var form = document.getElementById('payx-form');
  if (form) {
    var radios = form.querySelectorAll('input[name="payment_method"]');
    var panels = form.querySelectorAll('.payx-panel');
    var ref = document.getElementById('payx-ref');
    var hint = document.getElementById('payx-hint');
    var submit = document.getElementById('payx-submit');

    function refOk() { return /^[A-Za-z0-9]{6,40}$/.test((ref.value || '').replace(/[\s\-_]+/g, '')); }
    function picked() { var c = form.querySelector('input[name="payment_method"]:checked'); return c ? c.value : ''; }
    function refresh() {
      var key = picked();
      panels.forEach(function (p) { p.classList.toggle('show', p.getAttribute('data-panel') === key); });
      var active = form.querySelector('.payx-panel.show');
      hint.textContent = active ? 'Where to find it: ' + active.getAttribute('data-hint') : 'Pick a payment method above to see where to find it.';
      var ok = key !== '' && refOk();
      submit.disabled = !ok;
      submit.classList.toggle('is-disabled', !ok);
    }
    radios.forEach(function (r) { r.addEventListener('change', refresh); });
    ref.addEventListener('input', refresh);
    form.addEventListener('submit', function (e) {
      if (!(picked() !== '' && refOk())) { e.preventDefault(); refresh(); return; }
      submit.disabled = true; submit.textContent = 'SUBMITTING...';
    });
    refresh();

    form.addEventListener('click', function (e) {
      var btn = e.target.closest('.payx-copy');
      if (!btn) return;
      var text = btn.getAttribute('data-copy');
      var done = function () { var old = btn.textContent; btn.textContent = 'Copied'; btn.classList.add('ok'); setTimeout(function () { btn.textContent = old; btn.classList.remove('ok'); }, 1400); };
      if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, fallback); } else { fallback(); }
      function fallback() {
        var t = document.createElement('textarea'); t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); done(); } catch (err) {}
        document.body.removeChild(t);
      }
    });
  }

  var hold = document.getElementById('hold');
  if (hold) {
    var left = parseInt(hold.getAttribute('data-seconds'), 10) || 0;
    var clock = document.getElementById('hold-clock');
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
      if (left <= 0) { hold.classList.add('out'); hold.textContent = 'Payment window ended. Reloading...'; setTimeout(function () { location.reload(); }, 1500); return; }
      clock.textContent = pad(Math.floor(left / 3600)) + ':' + pad(Math.floor(left % 3600 / 60)) + ':' + pad(left % 60);
      hold.classList.toggle('low', left < 3600);
      left--; setTimeout(tick, 1000);
    }
    tick();
  }
})();
