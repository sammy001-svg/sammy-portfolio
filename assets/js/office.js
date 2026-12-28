const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const store = { get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } }, set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} } };

/* Side menu: slides in on small screens, remembers closed groups and scroll position */
const nav = $('#nav'), menuBtn = $('#menu');
let scrim;
const side = (open) => {
  nav.classList.toggle('open', open);
  menuBtn.setAttribute('aria-expanded', open);
  scrim?.remove();
  if (open) { scrim = Object.assign(document.createElement('div'), { className: 'scrim', onclick: () => side(false) }); document.body.append(scrim); $('a', nav).focus(); }
};
menuBtn.addEventListener('click', () => side(!nav.classList.contains('open')));
$('#more').addEventListener('click', () => side(true));
const shut = store.get('shut', []);
$$('details[data-group]', nav).forEach((d) => {
  if (shut.includes(d.dataset.group) && !$('[aria-current]', d)) d.open = false;
  d.addEventListener('toggle', () => store.set('shut', $$('details[data-group]:not([open])', nav).map((x) => x.dataset.group)));
});
const cur = $('[aria-current]', nav);
if (cur && cur.offsetTop > nav.clientHeight - 90) nav.scrollTop = cur.offsetTop - nav.clientHeight / 2;

/* Dropdowns: one at a time, closed by a click outside or Escape */
const drops = $$('.drop');
drops.forEach((d) => d.addEventListener('toggle', () => { if (d.open) drops.forEach((x) => { if (x !== d) x.open = false; }); }));
document.addEventListener('click', (e) => drops.forEach((d) => { if (!d.contains(e.target)) d.open = false; }));

/* Search and jump */
const pal = $('#palette'), pin = $('input', pal), plist = $('ul', pal);
const pages = [...$$('.links a', nav).map((a) => ({ title: $('span', a).textContent, note: a.closest('details')?.querySelector('summary').textContent.trim() || '', url: a.getAttribute('href'), icon: $('use', a).getAttribute('href').split('#')[1], area: a.className.slice(2) })),
  ...$$('.drop:first-of-type .pop a').map((a) => ({ title: 'New: ' + a.textContent.trim(), note: 'Add', url: a.getAttribute('href'), icon: 'plus', area: a.className.slice(2) }))];
let sel = 0, seq = 0, timer;
const paint = (list, q) => {
  plist.replaceChildren(...list.map((x, i) => {
    const li = document.createElement('li'), a = document.createElement('a'), t = document.createElement('span'), s = document.createElement('small');
    a.href = x.url; a.className = `a-${x.area}` + (i === sel ? ' sel' : '');
    t.className = 'tile'; t.innerHTML = `<svg class="i"><use href="../assets/icons.svg#${x.icon}"></use></svg>`;
    s.textContent = x.note; a.append(t, x.title, s); li.append(a); return li;
  }));
  if (!list.length) plist.innerHTML = '<li class="none">Nothing found.</li>';
};
const look = () => {
  const q = pin.value.trim().toLowerCase(), me = ++seq;
  sel = 0;
  const hits = pages.filter((x) => (x.title + ' ' + x.note).toLowerCase().includes(q)).slice(0, q ? 8 : 40);
  clearTimeout(timer);
  if (q.length < 2) return paint(hits);
  if (hits.length) paint(hits);
  timer = setTimeout(async () => {
    try { const r = await fetch('?p=search&q=' + encodeURIComponent(q)); if (me === seq && r.ok) paint([...await r.json(), ...hits]); } catch {}
  }, 160);
};
const openPal = () => { if (pal.open) return; pin.value = ''; pal.showModal(); look(); };
$('#find').addEventListener('click', openPal);
pin.addEventListener('input', look);
pal.addEventListener('click', (e) => { if (e.target === pal) pal.close(); });
pin.addEventListener('keydown', (e) => {
  const a = $$('a', plist);
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault();
    sel = Math.max(0, Math.min(a.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1)));
    a.forEach((x, i) => x.classList.toggle('sel', i === sel));
    a[sel]?.scrollIntoView({ block: 'nearest' });
  } else if (e.key === 'Enter' && a[sel]) { e.preventDefault(); a[sel].click(); }
});
addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPal(); }
  if (e.key === 'Escape') { drops.forEach((d) => { d.open = false; }); if (nav.classList.contains('open')) side(false); }
});

/* Website preview scales to its card */
const frame = $('.preview-frame');
if (frame) new ResizeObserver(([x]) => frame.style.setProperty('--s', x.contentRect.width / 1440)).observe(frame);

/* Alerts for reminders and schedule entries while the office is open */
const box = document.getElementById('alerts');
let seen = [];
try { seen = JSON.parse(sessionStorage.getItem('seen') || '[]'); } catch {}
async function check() {
  try {
    const r = await fetch('?p=due');
    if (!r.ok) return;
    for (const x of await r.json()) {
      if (seen.includes(x.key)) continue;
      seen.push(x.key);
      sessionStorage.setItem('seen', JSON.stringify(seen.slice(-50)));
      const el = Object.assign(document.createElement('button'), { className: 'alert', textContent: `${x.at}  ${x.title}`, title: 'Dismiss' });
      el.onclick = () => el.remove();
      box.append(el);
      if (window.Notification && Notification.permission === 'granted') new Notification(x.title, { body: x.at });
    }
  } catch {}
}
check();
setInterval(check, 45000);
if (window.Notification && Notification.permission === 'default') document.querySelector('.actions')?.addEventListener('click', () => Notification.requestPermission(), { once: true });

const bal = $('#balance[data-load]');
if (bal) fetch('?p=balance').then((r) => r.json()).then((x) => { bal.textContent = x; }).catch(() => {});

/* Notifications: a choice saves itself, tags go where the cursor is, and emails show at full height */
$$('form[data-auto]').forEach((f) => f.addEventListener('change', () => f.requestSubmit()));
let typed = null;
document.addEventListener('focusin', (e) => { if (e.target.matches('.sheet input[type=text],.sheet textarea')) typed = e.target; });
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-tag]');
  if (!b) return;
  const f = b.closest('form'), t = typed && f.contains(typed) ? typed : $('textarea', f);
  t.setRangeText(b.dataset.tag, t.selectionStart, t.selectionEnd, 'end'); t.focus();
  t.dispatchEvent(new Event('input', { bubbles: true }));
});
$$('iframe.mailbox').forEach((f) => {
  const fit = () => { try { const h = f.contentDocument?.body?.firstElementChild && f.contentDocument.documentElement.querySelector('body > table')?.offsetHeight; if (h) f.style.height = h + 'px'; } catch {} };
  f.addEventListener('load', fit); addEventListener('resize', fit); fit();
});

/* ---------- Pop-up forms ---------- */
const popup = $('#popup'), desk = matchMedia('(pointer: fine)').matches;
const ico = (n) => `<svg class="i" aria-hidden="true"><use href="../assets/icons.svg#${n}"></use></svg>`;
let dirty = false, busy = false, after = null;

/* A designed question box, in place of the browser's own */
const ask = (text, yes = 'Yes', bad = false) => new Promise((done) => {
  const d = document.createElement('dialog');
  d.className = 'ask' + (bad ? ' bad' : '');
  d.innerHTML = `<form method="dialog"><span class="badge-i">${ico(bad ? 'trash-2' : 'circle-alert')}</span><p></p><div><button class="btn" value="no">${yes === 'Discard' || yes === 'Leave' ? 'Keep editing' : 'Cancel'}</button><button class="btn primary" value="yes"></button></div></form>`;
  $('p', d).textContent = text; $('[value=yes]', d).textContent = yes;
  d.addEventListener('close', () => { d.remove(); done(d.returnValue === 'yes'); });
  d.addEventListener('click', (e) => { if (e.target === d) d.close('no'); });
  document.body.append(d); d.showModal();
});

/* Everything a form needs once it is on screen */
const wire = (root) => {
  const form = root.matches?.('form') ? root : $('form', root);
  if (!form) return;
  const val = (n) => form.elements[n]?.value ?? '';
  const when = () => $$('[data-when]', form).forEach((el) => { const [n, v] = el.dataset.when.split('='); el.hidden = !v.split(',').includes(val(n)); });
  // A box left alone on its row takes the whole row
  const even = () => {
    const kids = $$('.form > *', form).filter((x) => { x.classList.remove('solo'); return !x.hidden && x.type !== 'hidden'; });
    let half = null;
    [...kids, null].forEach((x) => {
      if (!x || x.matches('.wide') || getComputedStyle(x).gridColumnEnd === '-1') { half?.classList.add('solo'); half = null; } else half = half ? null : x;
    });
  };
  form.addEventListener('change', () => { when(); even(); }); when(); even();
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('change', () => { dirty = true; });
  $$('[data-people]', form).forEach((i) => i.addEventListener('change', () => {
    const o = $$('option', i.list).find((x) => x.value === i.value), f = form.elements;
    if (o?.dataset.phone) f.to_phone.value = o.dataset.phone;
    if (o?.dataset.email) f.to_email.value = o.dataset.email;
  }));
  $$('[data-set]', form).forEach((b) => {
    const f = form.elements[b.dataset.set], on = () => b.classList.toggle('on', f.value === b.dataset.value);
    b.addEventListener('click', () => { f.value = b.dataset.value; f.dispatchEvent(new Event('input', { bubbles: true })); f.dispatchEvent(new Event('change', { bubbles: true })); });
    form.addEventListener('input', on); on();
  });
  $$('input[type=range]', form).forEach((r) => { const o = r.nextElementSibling, f = () => { o.value = r.value; r.style.setProperty('--v', r.value + '%'); }; r.addEventListener('input', f); f(); });
  $$('[data-sms]', form).forEach((t) => {
    const s = document.createElement('small');
    t.after(s);
    const count = () => {
      const x = t.value.replace(/[’‘]/g, "'").replace(/[“”]/g, '"').replace(/[–—]/g, '-').replace(/…/g, '...'), n = [...x].length;
      const uni = /[^\n\r\x20-\x7E£¥èéùìòÇØøÅåÄÖÑÜ§äöñüà€]/.test(x), [one, more] = uni ? [70, 67] : [160, 153];
      s.textContent = n ? `${n} characters, ${n <= one ? 1 : Math.ceil(n / more)} SMS` : '';
    };
    t.addEventListener('input', count); count();
  });
  $$('[data-count]', form).forEach((t) => {
    const s = document.createElement('small'), max = Number(t.dataset.count); t.after(s);
    const count = () => { const n = [...t.value].length; s.textContent = n ? `${n} of ${max} letters${n > max ? '. Google may cut the end' : ''}` : ''; s.className = n > max ? 'over' : ''; };
    t.addEventListener('input', count); count();
  });
  // A business card draws itself while you type
  const live = $('[data-live]', form);
  if (live) {
    let wait, turn = 0;
    const paint = async () => {
      const now = ++turn, d = new FormData();
      new FormData(form).forEach((v, k) => { if (typeof v === 'string') d.append(k, v); });
      const pics = ['logo', 'photo'].map((n) => [n, form.elements[n]?.files?.[0]]).filter(([, f]) => f?.type.startsWith('image/'));
      pics.forEach(([n]) => d.append(`${n}_new`, '1'));
      try {
        const r = await fetch(live.dataset.live, { method: 'POST', body: d });
        if (!r.ok || now !== turn) return;
        live.innerHTML = await r.text();
        pics.forEach(([n, f]) => { const u = URL.createObjectURL(f); $$(`image[data-f=${n}]`, live).forEach((x) => x.setAttribute('href', u)); });
      } catch { /* the last picture stays */ }
    };
    const soon = () => { clearTimeout(wait); wait = setTimeout(paint, 260); };
    form.addEventListener('input', soon); form.addEventListener('change', soon); paint();
  }
  // Files to share travel in small pieces, one file after another, with their progress on screen
  const up = $('[data-upload]', form);
  if (up) {
    const pick = $('.zone input', up), ul = $('.up-list', up), types = JSON.parse(up.dataset.types), save = $('.sheet-foot .primary', form);
    const size = (b) => { for (const [i, u] of ['bytes', 'KB', 'MB', 'GB'].entries()) { if (b < 1000 || u === 'GB') return `${i > 1 && b < 10 ? b.toFixed(1) : Math.round(b)} ${u}`; b /= 1024; } };
    const queue = []; let on = false;
    const post = async (d, tries = 3) => {
      try { const r = await fetch(up.dataset.upload, { method: 'POST', body: d }); if (r.status === 401) throw Object.assign(new Error('You have been signed out. Refresh the page and sign in again.'), { stop: 1 }); if (r.status === 422) throw Object.assign(new Error((await r.json()).problem), { stop: 1 }); if (!r.ok) throw new Error('The upload stopped. Remove the file and add it again.'); return await r.json(); }
      catch (e) { if (e.stop || tries < 2) throw e.stop ? e : new Error('The upload stopped. Check your connection, then remove the file and add it again.'); await new Promise((f) => setTimeout(f, 1200)); return post(d, tries - 1); }
    };
    const run = async () => {
      if (on) return; on = true; form.loading = true; save.disabled = true; const was = save.innerHTML; save.textContent = 'Uploading…';
      while (queue.length) {
        const [f, li] = queue.shift(), bar = $('progress', li), small = $('small', li); let id = '', at = 0;
        try {
          do {
            if (!li.isConnected) break;
            const d = new FormData(), end = Math.min(at + 1048576, f.size);
            d.append('_t', form.elements._t.value); d.append('up', id); d.append('at', at); d.append('size', f.size);
            if (f.size) d.append('part', new Blob([await f.slice(at, end).arrayBuffer().catch(() => { throw Object.assign(new Error('This file could not be read. Folders must be zipped first.'), { stop: 1 }); })]), 'part');
            id = (await post(d)).up; at = end;
            bar.value = f.size ? at / f.size : 1; small.textContent = `${size(at)} of ${size(f.size)}`;
          } while (at < f.size);
          if (li.isConnected) { small.textContent = size(f.size); bar.remove(); [['up[]', id], ['upn[]', f.name]].forEach(([n, v]) => li.append(Object.assign(document.createElement('input'), { type: 'hidden', name: n, value: v }))); }
        } catch (e) { bar.remove(); small.className = 'err'; small.textContent = e.message; }
      }
      on = false; form.loading = false; save.disabled = false; save.innerHTML = was;
    };
    ['dragover', 'dragleave', 'drop'].forEach((n) => pick.addEventListener(n, () => pick.parentElement.classList.toggle('over', n === 'dragover')));
    pick.addEventListener('change', () => {
      const t = form.elements.title;
      if (!t.value.trim() && pick.files.length) t.value = pick.files[0].name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim().slice(0, 200);
      [...pick.files].forEach((f) => {
        const li = document.createElement('li'), [look, ic] = types[f.name.includes('.') ? f.name.split('.').pop().toLowerCase() : ''] || ['any', 'file'];
        li.innerHTML = `<span class="ft ${look}">${ico(ic)}</span><span class="un"><b></b><small></small><progress max="1" value="0"></progress></span><button type="button" class="btn icon-only" data-unfile>${ico('x')}</button>`;
        $('b', li).textContent = f.name; $('small', li).textContent = f.size > 1073741824 ? '' : `${size(f.size)}, waiting`; $('button', li).setAttribute('aria-label', `Remove ${f.name}`); $('progress', li).setAttribute('aria-label', `Uploading ${f.name}`);
        ul.append(li);
        if (f.size > 1073741824) { $('progress', li).remove(); $('small', li).className = 'err'; $('small', li).textContent = 'Files can be up to 1 GB'; } else queue.push([f, li]);
      });
      pick.value = ''; dirty = true; if (queue.length) run();
    });
    ul.addEventListener('click', (e) => {
      const li = e.target.closest('[data-unfile]')?.closest('li'); if (!li) return;
      const old = $('[data-id]', li); if (old) ul.after(Object.assign(document.createElement('input'), { type: 'hidden', name: 'drop_file[]', value: old.value }));
      li.remove(); dirty = true; pick.focus();
    });
  }
  $$('input[data-preview]', form).forEach((i) => {
    const z = i.closest('.zone');
    ['dragover', 'dragleave', 'drop'].forEach((n) => i.addEventListener(n, () => z.classList.toggle('over', n === 'dragover')));
    i.addEventListener('change', () => {
      $$('.picked', z.parentElement).forEach((x) => x.remove());
      z.classList.toggle('has', i.files.length > 0);
      $('b', z).textContent = i.files.length ? (i.files.length > 1 ? `${i.files.length} files chosen` : i.files[0].name) : 'Choose a file, or drop it here';
      const row = Object.assign(document.createElement('div'), { className: 'picked wide' });
      [...i.files].slice(0, 8).filter((f) => f.type.startsWith('image/')).forEach((f) => row.append(Object.assign(new Image(), { src: URL.createObjectURL(f), alt: f.name })));
      if (row.children.length) z.after(row);
    });
  });
};

const fill = (html) => {
  popup.innerHTML = html;
  const form = $('form', popup);
  wire(form); dirty = false; busy = false;
  popup.classList.toggle('roomy', form.classList.contains('roomy'));
  const wrong = $('[aria-invalid]', popup);
  if (wrong) { wrong.closest('details:not([open])')?.setAttribute('open', ''); wrong.focus(); wrong.scrollIntoView({ block: 'center' }); }
  else if (desk) ($$('.sheet-body :is(input:not([type=hidden],[type=radio],[type=checkbox],[type=file],[type=date],[type=datetime-local],[type=range]),textarea)', popup).find((x) => x.offsetParent) || $('h2', popup))?.focus();
  else $('h2', popup).focus();
};
const shutPopup = () => { popup.close(); popup.innerHTML = ''; };
const show = () => {
  if (popup.open) return;
  drops.forEach((d) => { d.open = false; });
  if (pal.open) pal.close();
  history.pushState({ popup: 1 }, '');
  popup.showModal();
};
const hide = (then) => { after = then || null; dirty = false; if (history.state?.popup) history.back(); else { shutPopup(); after?.(); } };
const tryHide = async () => { if (busy) return; if (!dirty || await ask('Close without saving? What you typed will be lost.', 'Discard')) hide(); };
addEventListener('popstate', async () => {
  if (!popup.open || history.state?.popup) return;
  if (busy || (dirty && !await ask('Close without saving? What you typed will be lost.', 'Discard'))) return history.pushState({ popup: 1 }, '');
  dirty = false; shutPopup();
  const f = after; after = null; f?.();
});
popup.addEventListener('cancel', (e) => { e.preventDefault(); tryHide(); });
popup.addEventListener('mousedown', (e) => { popup.dataset.out = e.target === popup ? 1 : ''; });
popup.addEventListener('click', (e) => { if (e.target === popup && popup.dataset.out) tryHide(); });

const openForm = async (url) => {
  popup.innerHTML = '<div class="sheet wait" aria-busy="true"><h2 id="sheet-title" class="sr">Opening</h2><i></i><i></i><i></i></div>';
  show();
  try {
    const r = await fetch(url, { headers: { 'X-Popup': '1' } });
    if (r.status === 401) return location.reload();
    if (!r.headers.get('X-Popup')) return location.assign(url);
    fill(await r.text());
  } catch { hide(() => { note('Could not open the form. Check your connection and try again.'); }); }
};
const note = (text) => { const el = Object.assign(document.createElement('button'), { className: 'alert', textContent: text }); el.onclick = () => el.remove(); box.append(el); setTimeout(() => el.remove(), 7000); };

addEventListener('beforeunload', (e) => { if ($('form', popup)?.loading) e.preventDefault(); });

const send = async (form, by) => {
  if (busy || form.loading) return;
  busy = true;
  const data = new FormData(form), say = $('[data-problem]', form), btns = $$('button', form);
  if (by?.name) data.append(by.name, by.value);
  btns.forEach((b) => { b.disabled = true; }); (by || $('.primary', form)).classList.add('going'); say.hidden = true;
  const problem = (t) => { busy = false; btns.forEach((b) => { b.disabled = false; b.classList.remove('going'); }); say.textContent = t; say.hidden = false; say.scrollIntoView({ block: 'center' }); };
  try {
    const r = await fetch(form.getAttribute('action'), { method: 'POST', body: data, headers: { 'X-Popup': '1' } });
    if (r.status === 401) return problem('You have been signed out. Copy anything you need, then refresh the page and sign in again.');
    if (r.headers.get('X-Popup')) { fill(await r.text()); dirty = true; return; }
    if (!(r.headers.get('Content-Type') || '').includes('json')) return problem(r.status === 403 ? await r.text() : 'It could not be saved. Please try again.');
    const j = await r.json();
    if (j.problem) return problem(j.problem);
    busy = false;
    // Something new with its own page (a debt, a goal) opens there. Everything else keeps you where you were.
    const there = /[?&]a=view\b/.test(j.go) ? j.go : '';
    hide(() => { if (there && new URL(there, location).search !== location.search) location.assign(there); else location.reload(); });
  } catch { problem('It could not be sent. Check your connection. What you typed is still here.'); }
};

document.addEventListener('click', (e) => {
  if (e.target.closest('[data-close]') && popup.open) { e.preventDefault(); return tryHide(); }
  const a = e.target.closest('a[href]');
  if (!a || a.target || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
  const u = new URL(a.href);
  if (u.origin !== location.origin || u.pathname !== location.pathname || !['new', 'edit', 'plan'].includes(u.searchParams.get('a'))) return;
  e.preventDefault();
  if (!popup.open) openForm(u.href);
  else if (!dirty) { popup.innerHTML = ''; openForm(u.href); }
  else ask('Leave this form? What you typed will be lost.', 'Leave').then((y) => { if (y) openForm(u.href); });
});

document.addEventListener('submit', async (e) => {
  const f = e.target, q = f.dataset.confirm;
  if (f.method === 'dialog') return;
  if (q && !f.sure) {
    e.preventDefault();
    const bad = q.startsWith('Delete');
    if (await ask(q, bad ? 'Delete' : 'Yes, continue', bad)) { f.sure = true; f.requestSubmit(e.submitter); }
    return;
  }
  if (popup.contains(f)) { e.preventDefault(); return send(f, e.submitter); }
  setTimeout(() => $$('button', f).forEach((b) => { b.disabled = true; })); // a double click must not save twice
});
addEventListener('pageshow', () => $$('button:disabled').forEach((b) => { b.disabled = false; }));

/* A form opened by its own address is lifted into the pop-up */
const src = $('#sheet-src');
if (src) {
  history.replaceState(null, '', src.dataset.back);
  const html = src.innerHTML, bad = $('[aria-invalid]', src);
  src.remove(); show(); fill(html); if (bad) dirty = true;
} else if (history.state?.popup) history.replaceState(null, '');

/* Arranging: drag the handle, or focus it and use the arrow keys */
$$('.sorter').forEach((ol) => {
  const store2 = async () => {
    const d = new FormData(); d.append('_t', ol.dataset.t); $$(':scope > li', ol).forEach((li) => d.append('ids[]', li.dataset.id));
    try { const r = await fetch(ol.dataset.order, { method: 'POST', body: d }); if (r.status !== 204) throw 0; } catch { note('The new order was not saved. Refresh the page and try again.'); }
  };
  let li = null, moved = false;
  ol.addEventListener('pointerdown', (e) => {
    const g = e.target.closest('.grip'); if (!g || e.button) return;
    li = g.closest('li'); moved = false; g.setPointerCapture(e.pointerId); li.classList.add('lift');
  });
  ol.addEventListener('pointermove', (e) => {
    if (!li) return;
    const edge = 90; if (e.clientY < edge) scrollBy(0, -14); else if (e.clientY > innerHeight - edge) scrollBy(0, 14);
    const over = $$(':scope > li', ol).find((x) => { if (x === li) return false; const b = x.getBoundingClientRect(); return e.clientY > b.top && e.clientY < b.bottom && e.clientX > b.left && e.clientX < b.right; });
    if (!over) return;
    const b = over.getBoundingClientRect(), all = [...ol.children], down = all.indexOf(over) > all.indexOf(li);
    if (down ? e.clientY > b.top + b.height / 2 : e.clientY < b.top + b.height / 2) { over[down ? 'after' : 'before'](li); moved = true; }
  });
  const drop = () => { if (!li) return; li.classList.remove('lift'); li = null; if (moved) store2(); };
  ol.addEventListener('pointerup', drop); ol.addEventListener('pointercancel', drop);
  let t; ol.addEventListener('keydown', (e) => {
    const g = e.target.closest('.grip'); if (!g || !['ArrowUp', 'ArrowDown'].includes(e.key)) return;
    e.preventDefault();
    const x = g.closest('li'), up = e.key === 'ArrowUp', to = up ? x.previousElementSibling : x.nextElementSibling;
    if (!to) return;
    to[up ? 'before' : 'after'](x); g.focus(); x.scrollIntoView({ block: 'nearest' });
    clearTimeout(t); t = setTimeout(store2, 500);
  });
});

document.addEventListener('click', async (e) => {
  const c = e.target.closest('[data-copy]'); if (!c) return;
  const t = $('span', c), was = c.dataset.was ??= t.textContent;
  try { await navigator.clipboard.writeText(c.dataset.copy); } catch { const i = Object.assign(document.createElement('textarea'), { value: c.dataset.copy }); c.after(i); i.select(); document.execCommand('copy'); i.remove(); }
  t.textContent = 'Copied'; setTimeout(() => { t.textContent = was; }, 1800);
});

/* A picture of each new or changed card, for the preview people see in WhatsApp and other chats */
(async () => {
  for (const x of $$('[data-shot]')) {
    try {
      const d = new FormData(); d.append('_t', x.closest('ol').dataset.t);
      d.append('shot', await CardArt.blob(await CardArt.draw($('svg[data-side=front]', x), 1200), 'image/jpeg', .9), 'card.jpg');
      await fetch(x.dataset.shot, { method: 'POST', body: d });
    } catch { /* tried again on the next visit */ }
  }
})();
