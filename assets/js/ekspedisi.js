/* Halaman Ekspedisi: salin alamat + toast. */
(() => {
  'use strict';

  const toast = document.getElementById('toast');
  let timer;
  const say = (msg) => {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(() => toast.classList.remove('show'), 1800);
  };

  const fallbackCopy = (text) => {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { /* abaikan */ }
    document.body.removeChild(ta);
    return ok;
  };

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.js-copy');
    if (!btn) return;
    const text = btn.dataset.text || '';
    let ok = false;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        ok = true;
      }
    } catch (err) { /* lanjut ke cadangan */ }
    if (!ok) ok = fallbackCopy(text);
    say(ok ? 'Alamat disalin' : 'Gagal menyalin alamat');
  });
})();