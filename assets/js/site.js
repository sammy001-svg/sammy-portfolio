const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const words = JSON.parse($('#words')?.textContent || '{}'), T = (s) => words[s] || s; // the page's language
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Tabs. The address keeps the open section, so links and the back button work. */
const tabs = $$('[data-tab]');
if (tabs.length) {
  const show = (id, scroll) => {
    if (!tabs.some((t) => t.dataset.tab === id)) id = 'about';
    $$('.panel').forEach((p) => p.classList.toggle('on', p.id === id));
    tabs.forEach((t) => (t.dataset.tab === id ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current')));
    if (scroll) {
      const top = $('.body').getBoundingClientRect().top + scrollY - 10;
      if (scrollY > top || scroll === 'jump') scrollTo({ top, behavior: calm ? 'auto' : 'smooth' });
    }
  };
  show(location.hash.slice(1));
  addEventListener('hashchange', () => show(location.hash.slice(1), true));
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    const id = a?.getAttribute('href').slice(1);
    if (!a || !tabs.some((t) => t.dataset.tab === id)) return;
    e.preventDefault();
    if (location.hash !== `#${id}`) history.pushState(null, '', `#${id}`);
    show(id, a.dataset.tab ? true : 'jump');
  });
  addEventListener('popstate', () => show(location.hash.slice(1)));
}

/* Rotating job title */
const role = $('[data-roles]');
if (role && !calm) {
  const list = JSON.parse(role.dataset.roles);
  let i = 0;
  if (list.length > 1) setInterval(() => {
    role.classList.add('swap');
    setTimeout(() => { role.textContent = list[(i = (i + 1) % list.length)]; role.classList.remove('swap'); }, 250);
  }, 3200);
}

/* Pop-ups, and projects by category */
$$('[data-open]').forEach((b) => b.addEventListener('click', (e) => {
  if (e.ctrlKey || e.metaKey || e.shiftKey) return; // some of these are links too: open them in a new tab when asked
  e.preventDefault(); const from = b.closest('dialog'), to = document.getElementById(b.dataset.open), back = $('header > .pb', to);
  if (back && !b.matches('.pb')) back.hidden = !from;
  from?.close(); to.showModal(); // one pop-up at a time
}));
$$('dialog').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));
$$('.filters button').forEach((b) => b.addEventListener('click', () => {
  $$('.filters button').forEach((x) => x.setAttribute('aria-pressed', x === b));
  $$('#work .card').forEach((c) => { c.hidden = b.dataset.cat && c.dataset.cat !== b.dataset.cat; });
}));

/* Contact form */
const form = $('#message');
form?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const note = $('.note', form), btn = $('button', form);
  btn.disabled = true;
  note.textContent = T('Sending…');
  try {
    const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
    const j = await r.json();
    note.textContent = j.message;
    if (j.ok) form.reset();
  } catch {
    note.textContent = T('Your message was not sent. Check your connection, or use WhatsApp above.');
  }
  btn.disabled = false;
  note.scrollIntoView({ block: 'nearest' });
});

/* Links and cards pages: counting clicks, copying and sharing */
document.addEventListener('click', async (e) => {
  const l = e.target.closest('[data-count]');
  if (l && navigator.sendBeacon) { const d = new FormData(); d.append('l', l.dataset.count); navigator.sendBeacon('count.php', d); }
  if (e.target.closest('a[href*="wa.me/"]') && !e.target.closest('.share') && navigator.sendBeacon) { const d = new FormData(); d.append('w', 1); navigator.sendBeacon('count.php', d); }
  const c = e.target.closest('[data-copy]');
  if (c) {
    const t = $('span', c), was = c.dataset.was ??= t.textContent;
    try { await navigator.clipboard.writeText(c.dataset.copy); } catch {
      const i = Object.assign(document.createElement('textarea'), { value: c.dataset.copy }); c.after(i); i.select(); document.execCommand('copy'); i.remove();
    }
    t.textContent = T('Copied'); setTimeout(() => { t.textContent = was; }, 1800);
  }
  const n = e.target.closest('[data-native]');
  if (n) navigator.share(JSON.parse(n.dataset.native)).catch(() => {});
});
$$('[data-native]').forEach((b) => { b.hidden = !navigator.share; });
