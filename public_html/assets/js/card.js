/* Turns a business card on the page into a picture or a print-ready PDF. Everything happens on the visitor's device. */
const say2 = (s) => (typeof T === 'undefined' ? s : T(s)); // the website may be in another language
const CardArt = (() => {
  const root = new URL('../../', document.currentScript.src).href;
  const asData = async (url) => {
    const r = await fetch(url);
    if (!r.ok) throw new Error(url);
    const b = await r.blob();
    return new Promise((ok, no) => { const f = new FileReader(); f.onload = () => ok(f.result); f.onerror = no; f.readAsDataURL(b); });
  };
  let fonts;
  const css = () => fonts ??= Promise.all([['Montserrat', '100 900', 'montserrat'], ['Poppins', 400, 'poppins-400'], ['Poppins', 500, 'poppins-500']]
    .map(async ([n, w, f]) => `@font-face{font-family:${n};font-weight:${w};src:url(${await asData(`${root}assets/fonts/${f}.woff2`)})}`)).then((x) => x.join('')).catch((e) => { fonts = null; throw e; });

  /** @param bleed units past each edge: 30 is 3 mm. Returns a canvas. */
  const draw = async (svg, width, bleed = 0) => {
    const c = svg.cloneNode(true), w = 900 + bleed * 2, h = 550 + bleed * 2, height = Math.round(width * h / w);
    c.setAttribute('viewBox', `${-bleed} ${-bleed} ${w} ${h}`); c.setAttribute('width', width); c.setAttribute('height', height);
    await Promise.all([...c.querySelectorAll('image')].map(async (i) => {
      const u = i.getAttribute('href');
      if (u && !u.startsWith('data:')) i.setAttribute('href', await asData(new URL(u, location.href)));
    }));
    const s = document.createElementNS('http://www.w3.org/2000/svg', 'style'); s.textContent = await css(); c.prepend(s);
    const img = new Image();
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(c));
    await img.decode();
    const cv = Object.assign(document.createElement('canvas'), { width, height }), x = cv.getContext('2d');
    x.fillStyle = '#fff';
    // Safari draws the text and photos only on the second try
    for (let n = 0; n < (/^((?!chrome|android).)*safari/i.test(navigator.userAgent) ? 3 : 1); n++) { if (n) await new Promise((r) => setTimeout(r, 180)); x.fillRect(0, 0, width, height); x.drawImage(img, 0, 0, width, height); }
    return cv;
  };
  const blob = (cv, type, q) => new Promise((ok, no) => cv.toBlob((b) => (b ? ok(b) : no(new Error('empty'))), type, q));

  /** Two pages at 90 x 55 mm, with 3 mm of extra colour around each for trimming. */
  const pdf = async (sides, title) => {
    const k = 72 / 254, n = (v) => (v * k).toFixed(3), W = n(960), H = n(610), trim = `[${n(30)} ${n(30)} ${n(930)} ${n(580)}]`;
    const pics = [];
    for (const s of sides) { const cv = await draw(s, 2268, 30); pics.push([cv.width, cv.height, new Uint8Array(await (await blob(cv, 'image/jpeg', .94)).arrayBuffer())]); }
    const enc = new TextEncoder(), out = [], at = []; let len = 0;
    const put = (x) => { const b = typeof x === 'string' ? enc.encode(x) : x; out.push(b); len += b.length; };
    const obj = (i, ...x) => { at[i] = len; put(`${i} 0 obj\n`); x.forEach(put); put('\nendobj\n'); };
    put('%PDF-1.4\n%\u00e2\u00e3\n');
    obj(1, '<</Type/Catalog/Pages 2 0 R>>');
    obj(2, `<</Type/Pages/Count ${pics.length}/Kids[${pics.map((_, i) => `${4 + i * 3} 0 R`).join(' ')}]>>`);
    obj(3, `<</Title<FEFF${[...title].map((c) => c.charCodeAt(0).toString(16).padStart(4, '0')).join('')}>>>`);
    pics.forEach(([w, h, d], i) => {
      const p = 4 + i * 3, draws = `q ${W} 0 0 ${H} 0 0 cm /I Do Q`;
      obj(p, `<</Type/Page/Parent 2 0 R/MediaBox[0 0 ${W} ${H}]/BleedBox[0 0 ${W} ${H}]/CropBox${trim}/TrimBox${trim}/Resources<</XObject<</I ${p + 2} 0 R>>>>/Contents ${p + 1} 0 R>>`);
      obj(p + 1, `<</Length ${draws.length}>>stream\n${draws}\nendstream`);
      obj(p + 2, `<</Type/XObject/Subtype/Image/Width ${w}/Height ${h}/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length ${d.length}>>stream\n`, d, '\nendstream');
    });
    const start = len;
    put(`xref\n0 ${at.length}\n0000000000 65535 f \n${at.slice(1).map((x) => String(x).padStart(10, '0') + ' 00000 n \n').join('')}trailer<</Size ${at.length}/Root 1 0 R/Info 3 0 R>>\nstartxref\n${start}\n%%EOF`);
    return new Blob(out, { type: 'application/pdf' });
  };
  const save = (b, name) => { const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(b), download: name }); document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 60000); };
  return { draw, blob, pdf, save };
})();

document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-dl]'); if (!b) return;
  const card = b.closest('[data-card]'), side = (s) => card.querySelector(`svg[data-side=${s}]`), say = card.querySelector('[role=status]'), name = card.dataset.card;
  b.disabled = true; if (say) say.textContent = say2('Preparing your card…');
  try {
    if (b.dataset.dl === 'pdf') CardArt.save(await CardArt.pdf([side('front'), side('back')], name), `${name}.pdf`);
    else CardArt.save(await CardArt.blob(await CardArt.draw(side(b.dataset.dl), 2126), 'image/png'), `${name}-${b.dataset.dl}.png`);
    if (say) say.textContent = say2('Downloaded.');
  } catch { if (say) say.textContent = say2('The card could not be prepared. Check your connection and try again.'); }
  b.disabled = false;
});
