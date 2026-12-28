(() => {
  const root = document.documentElement;
  root.classList.add('js');
  try { const t = localStorage.getItem('theme'); if (t === 'dark' || t === 'light') root.dataset.theme = t; } catch {}
  const tint = () => { const m = document.querySelector('meta[name=theme-color]'); if (m) m.content = m.dataset[root.dataset.theme] || m.content; };
  document.addEventListener('DOMContentLoaded', tint);
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-theme-toggle]')) return;
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    tint();
    try { localStorage.setItem('theme', root.dataset.theme); } catch {}
  });
})();
