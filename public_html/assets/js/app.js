/* Installing as an app: used by the website and the office, each with its own service worker */
(() => {
  if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register('sw.js').catch(() => {}));
  const btns = [...document.querySelectorAll('[data-install]')], help = document.querySelector('[data-install-help]');
  const inApp = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  const ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const show = (on) => btns.forEach((b) => { b.hidden = !on; });
  let ask;
  if (inApp) return;
  if (ios && help) show(true);
  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); ask = e; show(true); });
  addEventListener('appinstalled', () => { ask = null; show(false); });
  btns.forEach((b) => b.addEventListener('click', async () => {
    if (!ask) { if (help) help.hidden = !help.hidden; return; }
    ask.prompt();
    if ((await ask.userChoice).outcome === 'accepted') show(false);
    ask = null;
  }));
})();
