// Página offline: usa o tema do site e recarrega sozinha quando a conexão volta.
(() => {
  try {
    const t = localStorage.getItem('ducks-theme');
    if (t && /^[a-z]+$/.test(t)) document.documentElement.dataset.theme = t;
  } catch (_) { /* sem acesso ao armazenamento */ }
  const retry = () => window.location.reload();
  window.addEventListener('online', retry);
  document.querySelector('[data-retry]')?.addEventListener('click', (ev) => { ev.preventDefault(); retry(); });
})();
