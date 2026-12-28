/* Opens shared files on the page. Without this script each file simply opens in a new tab. */
(() => {
  const box = document.getElementById('viewer'); if (!box) return;
  const all = [...document.querySelectorAll('[data-view]')], stage = box.querySelector('.vw'), dl = box.querySelector('header a');
  const touch = matchMedia('(pointer: coarse)').matches;
  // Phones show only the first page of a PDF inside another page, so there it opens in its own tab
  const list = all.filter((a) => !(touch && a.dataset.view === 'pdf'));
  let at = 0, turn = 0;
  const make = (tag, o) => Object.assign(document.createElement(tag), o);
  const say = (t) => stage.replaceChildren(make('p', { className: 'vw-say', textContent: t }));
  const show = async (i) => {
    at = i; const a = list[i], kind = a.dataset.view, now = ++turn, name = a.dataset.name;
    box.querySelector('h2').textContent = name;
    const save = document.querySelector(`[data-dl-of="${CSS.escape(a.getAttribute('href'))}"]`);
    dl.hidden = !save; if (save) dl.href = save.href;
    box.querySelectorAll('[data-go]').forEach((b) => { b.hidden = list.length < 2; b.disabled = !list[i + Number(b.dataset.go)]; });
    stage.className = `vw is-${kind}`; stage.scrollTop = 0;
    const bad = () => { if (now === turn) say(save ? 'This file cannot be shown here. Download it to open it.' : 'This file cannot be shown here.'); };
    if (kind === 'image') { const m = make('img', { alt: name, onerror: bad }); m.src = a.href; stage.replaceChildren(m); }
    else if (kind === 'pdf') stage.replaceChildren(make('iframe', { src: a.href + (save ? '' : '#toolbar=0'), title: name }));
    else if (kind === 'video' || kind === 'audio') { const m = make(kind, { controls: true, preload: 'metadata', onerror: bad }); if (!save) m.setAttribute('controlslist', 'nodownload'); m.src = a.href; stage.replaceChildren(m); }
    else {
      say('Opening…');
      try { const r = await fetch(`${a.href}&page=1`); if (!r.ok) throw 0; const h = await r.text(); if (now === turn) stage.innerHTML = h; } catch { bad(); }
    }
  };
  all.forEach((a) => a.addEventListener('click', (e) => {
    const i = list.indexOf(a); if (i < 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault(); box.showModal(); show(i);
  }));
  box.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => show(at + Number(b.dataset.go))));
  box.querySelector('[data-shut]').addEventListener('click', () => box.close());
  box.addEventListener('close', () => { turn++; stage.replaceChildren(); list[at]?.focus(); }); // also stops a playing video
  box.addEventListener('keydown', (e) => {
    const s = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (!s || e.target.matches('video,audio')) return;
    if (list[at + s]) { e.preventDefault(); show(at + s); }
  });
})();
