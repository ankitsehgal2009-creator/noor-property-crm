/* NOOR Property Connector — gallery and enquiry form. No jQuery needed. */
(function () {
  function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    document.querySelectorAll('[data-noor-gallery]').forEach(function (g) {
      var main = g.querySelector('.noor-gallery-main');
      g.querySelectorAll('.noor-thumbs button').forEach(function (b) {
        b.addEventListener('click', function () {
          main.src = b.dataset.src;
          g.querySelectorAll('.noor-thumbs button').forEach(function (x) { x.classList.toggle('on', x === b); });
        });
      });
    });
    document.querySelectorAll('[data-noor-enquiry]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = f.querySelector('.noor-msg'), btn = f.querySelector('button[type=submit]');
        var data = {};
        new FormData(f).forEach(function (v, k) { data[k] = v; });
        msg.className = 'noor-msg'; msg.textContent = NoorPC.i18n.sending; btn.disabled = true;
        fetch(NoorPC.rest + 'enquiry', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': NoorPC.nonce }, body: JSON.stringify(data), credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
          .then(function (res) {
            if (!res.ok || !res.j.ok) throw new Error(res.j.message || NoorPC.i18n.error);
            msg.className = 'noor-msg ok'; msg.textContent = res.j.message || msg.dataset.thanks; f.reset();
            document.dispatchEvent(new CustomEvent('noor:enquiry', { detail: data }));
            if (window.gtag) window.gtag('event', 'generate_lead', { method: 'noor_enquiry' });
            if (window.fbq) window.fbq('track', 'Lead');
          })
          .catch(function (err) { msg.className = 'noor-msg bad'; msg.textContent = err.message || NoorPC.i18n.error; })
          .finally(function () { btn.disabled = false; });
      });
    });
  });
})();
