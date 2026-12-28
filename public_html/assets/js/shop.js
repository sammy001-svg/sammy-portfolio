/* Marketplace, partner and project pop-ups, the moving banner, categories and pictures. Uses $, $$ and calm from site.js. */

/* Forms that send without leaving the page */
const said = (box, title, text, chat) => {
  const d = Object.assign(document.createElement('div'), { className: 'pbody pend' });
  d.innerHTML = '<span class="ring done"></span><h3 tabindex="-1"></h3><p></p>';
  $('h3', d).textContent = title; $('p', d).textContent = text;
  $('.ring', d).append(sign('check'));
  if (chat) { const a = Object.assign(document.createElement('a'), { className: 'btn fill', href: chat, target: '_blank', rel: 'noopener', textContent: T('Continue on WhatsApp') }); a.prepend(sign('whatsapp')); d.append(a); }
  box.after(d); box.hidden = true; $('h3', d).focus(); return d;
};
const sign = (n) => { const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); s.setAttribute('class', 'i'); s.setAttribute('aria-hidden', 'true'); const u = document.createElementNS(s.namespaceURI, 'use'); u.setAttribute('href', `${sprite}#${n}`); s.append(u); return s; };
const sprite = ($('svg.i use')?.getAttribute('href') || 'assets/icons.svg#x').split('#')[0];
$$('form[data-ajax]').forEach((f) => f.addEventListener('submit', async (e) => {
  e.preventDefault();
  const note = $('.note', f), btn = $('button:not([type=button])', f);
  const wrong = (el, m) => { note.textContent = m; note.classList.add('bad'); if (el && el.offsetParent) { el.setAttribute('aria-invalid', 'true'); el.focus(); } else note.scrollIntoView({ block: 'nearest' }); };
  $$('[aria-invalid]', f).forEach((x) => x.removeAttribute('aria-invalid')); note.classList.remove('bad');
  const miss = $$('input,textarea,select', f).find((x) => x.offsetParent && !x.checkValidity());
  if (miss) return wrong(miss, miss.validity.valueMissing ? T('Please fill in this box.') : miss.validationMessage);
  btn.disabled = true; note.textContent = T('Sending…');
  try {
    const j = await (await fetch(f.action, { method: 'POST', body: new FormData(f) })).json();
    note.textContent = '';
    if (!j.ok) wrong(j.field && f.elements[j.field], j.message);
    else if (j.wait) watchSoda(f, j);
    else { const d = said(f, T('Thank you'), j.message, j.chat); f.reset(); f.dispatchEvent(new Event('change')); f.closest('dialog').addEventListener('close', () => { d.remove(); f.hidden = false; }, { once: true }); }
  } catch { wrong(null, T('That was not sent. Check your connection and try again.')); }
  btn.disabled = false;
}));

document.addEventListener('input', (e) => { if (e.target.closest('form[data-ajax]')) { e.target.removeAttribute('aria-invalid'); const n = $('.note.bad', e.target.form); if (n) { n.textContent = ''; n.classList.remove('bad'); } } });

/* Soda: amounts, ways to pay, and waiting for the PIN */
const soda = $('form[data-soda]');
let turn = 0;
if (soda) {
  const amount = soda.elements.amount, label = $('button:not([type=button]) span', soda), btn = label.parentElement;
  const draw = () => {
    const how = soda.elements.method.value, n = Number(amount.value) || 0;
    $$('[data-for]', soda).forEach((x) => { x.hidden = x.dataset.for !== how; });
    const cur = how === 'bank' ? soda.elements.currency.value : 'KES';
    $('[data-soda-cur]', soda).textContent = cur;
    label.textContent = how === 'bank' ? btn.dataset.labelBank : btn.dataset.labelMpesa.replace('{n}', Math.ceil(n).toLocaleString('en'));
    if (soda.elements.phone) soda.elements.phone.required = how === 'mpesa';
    $$('[name=cups]', soda).forEach((r) => { r.checked = Number(r.value) === n; });
  };
  soda.addEventListener('change', (e) => { if (e.target.name === 'cups') amount.value = e.target.value; draw(); });
  amount.addEventListener('input', draw); draw();
}
const watchSoda = async (f, j) => {
  const box = $('[data-wait]'), again = $('[data-again]', box), ring = $('.ring', box), mine = ++turn, end = Date.now() + 100000;
  const tell = (cls, t, m) => { ring.className = `ring ${cls}`; $('h3', box).textContent = t; $('p', box).textContent = m; again.hidden = cls !== 'fail'; $('use', ring).setAttribute('href', `${sprite}#${cls === 'done' ? 'check' : 'smartphone'}`); };
  f.hidden = true; box.hidden = false; tell('', T('Check your phone'), j.message);
  const back = () => { turn++; box.hidden = true; f.hidden = false; };
  again.onclick = back;
  while (turn === mine) {
    await new Promise((r) => setTimeout(r, 3000));
    if (turn !== mine) return;
    let s = null;
    try { s = await (await fetch(`request.php?gift=${j.wait}`)).json(); } catch { /* a weak connection: ask again */ }
    if (s?.status === 'paid') { tell('done', T('Payment received'), s.message + (s.receipt ? ` ${T('Receipt')} ${s.receipt}.` : '')); f.reset(); f.dispatchEvent(new Event('change')); f.closest('dialog').addEventListener('close', back, { once: true }); return; }
    if (s?.status === 'failed') return tell('fail', T('Not paid'), s.message);
    if (Date.now() > end) return tell('slow', T('Still waiting'), T('I have not heard from M-Pesa yet. If you entered your PIN and got a message from M-Pesa, it went through. Do not send it again.'));
  }
};

/* Which item a quotation is for */
const quote = $('#quote');
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-open=quote]'); if (!b || !quote || $('main.buy')) { if (!b || !b.dataset.item) return; }
  const it = b.dataset.item || '', f = $('form[data-ajax]', quote);
  $('[name=item]', f).value = it; $('[data-named]', f).hidden = !it; $('[data-unnamed]', f).hidden = !!it; f.elements.need.required = !it;
  if (it) { $('[data-named] b', f).textContent = b.dataset.title; $('[data-named] small', f).textContent = b.dataset.price; }
});
if (quote && location.hash === '#quote') quote.showModal();

/* Moving banner */
const reel = $('.reel .track2');
if (reel && reel.children.length > 1) {
  const box = reel.parentElement, dots = $$('[data-to]', box), hold = $('[data-hold]', box), many = reel.children.length;
  let at = 0, stop = calm, over = false;
  const go = (i, by) => { at = (i + many) % many; reel.scrollTo({ left: at * reel.clientWidth, behavior: calm ? 'auto' : 'smooth' }); if (by) stopIt(true); };
  const mark = () => { dots.forEach((d, i) => (i === at ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current'))); [...reel.children].forEach((s, i) => { s.inert = i !== at; }); };
  const stopIt = (v) => { stop = v; hold.setAttribute('aria-pressed', v); };
  let t; reel.addEventListener('scroll', () => { clearTimeout(t); t = setTimeout(() => { at = Math.round(reel.scrollLeft / reel.clientWidth); mark(); }, 90); });
  $$('[data-go]', box).forEach((b) => b.addEventListener('click', () => go(at + Number(b.dataset.go), true)));
  dots.forEach((d) => d.addEventListener('click', () => go(Number(d.dataset.to), true)));
  hold.addEventListener('click', () => stopIt(!stop));
  box.addEventListener('pointerenter', () => { over = true; }); box.addEventListener('pointerleave', () => { over = false; });
  addEventListener('resize', () => { reel.scrollLeft = at * reel.clientWidth; });
  setInterval(() => { if (!stop && !over && !document.hidden && !$('dialog[open]') && !box.contains(document.activeElement)) go(at + 1); }, 6000);
  stopIt(stop); mark();
}

/* Categories and search */
const wares = $$('.shop .ware');
if (wares.length) {
  const links = $$('.cats [data-cat]'), seek = $('[data-seek]');
  let cat = $('.cats [aria-current]')?.dataset.cat || '';
  const sift = () => {
    const words = (seek?.value || '').toLowerCase().split(/\s+/).filter(Boolean);
    let n = 0;
    wares.forEach((w) => { const on = (!cat || w.dataset.cat === cat) && words.every((x) => w.dataset.text.includes(x)); w.hidden = !on; n += on; });
    $('.none').hidden = n > 0; $('[data-found]').textContent = `${n} ${T('shown')}`;
  };
  links.forEach((a) => a.addEventListener('click', (e) => {
    if (e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault(); cat = a.dataset.cat; links.forEach((x) => (x === a ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current')));
    history.replaceState(null, '', a.href); sift();
  }));
  seek?.addEventListener('input', sift);
}

/* Pictures: small ones change the big one, and the big one opens full size */
const zoom = $('#zoom');
if (zoom) {
  const big = $('.view2 [data-zoom]'), list = $$('[data-pic]').map((x) => x.dataset.pic);
  if (!list.length && big) list.push(big.getAttribute('href'));
  let at = 0;
  const put = (i) => { at = (i + list.length) % list.length; $('img', zoom).src = list[at]; $('img', zoom).alt = `${T('Picture')} ${at + 1} / ${list.length}`; };
  $$('.thumbs [data-pic]').forEach((b) => b.addEventListener('click', () => {
    $$('.thumbs button').forEach((x) => (x === b ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current')));
    big.href = b.dataset.pic; $('img', big).src = b.dataset.pic;
  }));
  $$('[data-zoom]').forEach((a) => a.addEventListener('click', (e) => { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); put(Math.max(0, list.indexOf(a.getAttribute('href')))); zoom.showModal(); }));
  $$('[data-step]', zoom).forEach((b) => { b.hidden = list.length < 2; b.addEventListener('click', () => put(at + Number(b.dataset.step))); });
  zoom.addEventListener('keydown', (e) => { const s = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (s) put(at + s); });
}
