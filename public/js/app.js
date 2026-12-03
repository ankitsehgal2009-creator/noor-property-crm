/* NOOR Property CRM – small vanilla JS, no build step needed. */
(function () {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

  // Dialogs: <a data-open="id"> opens <dialog id>, [data-close] closes
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) {
      const d = document.getElementById(opener.dataset.open);
      if (d && d.showModal) { e.preventDefault(); d.showModal(); }
    }
    const closer = e.target.closest('[data-close]');
    if (closer) { closer.closest('dialog')?.close(); }
    const dlg = e.target.tagName === 'DIALOG' ? e.target : null;
    if (dlg) { const r = dlg.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dlg.close(); }
    const conf = e.target.closest('[data-confirm]');
    if (conf && !confirm(conf.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
  });

  // Copy to clipboard
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    e.preventDefault();
    try { await navigator.clipboard.writeText(b.dataset.copy); const t = b.textContent; b.textContent = b.dataset.copied || 'Copied'; setTimeout(() => (b.textContent = t), 1400); } catch (_) {}
  });

  // Kanban drag & drop (desktop) – POST new stage
  let dragged = null;
  document.querySelectorAll('.kcard[draggable]').forEach((c) => {
    c.addEventListener('dragstart', () => { dragged = c; c.classList.add('dragging'); });
    c.addEventListener('dragend', () => { c.classList.remove('dragging'); dragged = null; });
  });
  document.querySelectorAll('.kcol[data-stage]').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('over'); });
    col.addEventListener('dragleave', () => col.classList.remove('over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault(); col.classList.remove('over');
      if (!dragged) return;
      col.querySelector('.kcol-body').appendChild(dragged);
      const n = col.querySelector('[data-count]'); 
      await fetch(dragged.dataset.stageUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, body: JSON.stringify({ stage: col.dataset.stage }) });
      document.querySelectorAll('.kcol[data-stage]').forEach((k) => { const c = k.querySelector('[data-count]'); if (c) c.textContent = k.querySelectorAll('.kcard').length; });
    });
  });

  // Live price: rate × area (+PLC% + extras)
  document.querySelectorAll('[data-price-calc]').forEach((form) => {
    const out = form.querySelector('[data-price-out]');
    const f = (n) => parseFloat(form.querySelector(`[name="${n}"]`)?.value || 0) || 0;
    const fmt = (v) => '₹ ' + Math.round(v).toLocaleString('en-IN');
    const run = () => { const base = f('rate') * f('area'); const total = base + base * f('plc_pct') / 100 + f('extra_charges'); if (out) out.textContent = total ? fmt(total) : '—'; };
    form.addEventListener('input', run); run();
  });

  // Auto-submit selects
  document.querySelectorAll('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  // Register the service worker for the installable app (PWA)
  if ('serviceWorker' in navigator && location.protocol === 'https:') {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
  }
})();
