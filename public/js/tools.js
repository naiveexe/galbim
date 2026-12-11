/* Galbim Downloader — semua alat PDF & gambar. Sebagian besar diproses di browser. */
const root = document.getElementById('tool');
const tool = root.dataset.tool;
const engine = root.dataset.engine;
const $ = id => document.getElementById(id);
const fileInput = $('fileInput'), dropzone = $('dropzone'), list = $('fileList');
const runBtn = $('runBtn'), errEl = $('toolError'), statusEl = $('status');
const results = $('results'), workspace = $('workspace');
const { PDFDocument, StandardFonts, rgb, degrees } = PDFLib;
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

let files = [];
const kb = n => n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.ceil(n / 1024) + ' KB';
const baseName = name => name.replace(/\.[^.]+$/, '');
const setStatus = t => (statusEl.textContent = t || '');
const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

/* ---------- daftar file ---------- */
function render() {
  list.innerHTML = '';
  files.forEach((f, i) => {
    const li = document.createElement('li');
    li.className = 'file-item';
    li.innerHTML = `<span>${i + 1}. ${esc(f.name)} <span class="muted small">(${kb(f.size)})</span></span>
      <span class="file-actions"><button data-a="up" aria-label="Move up">↑</button><button data-a="down" aria-label="Move down">↓</button><button data-a="del" aria-label="Remove">✕</button></span>`;
    li.querySelectorAll('button').forEach(b => b.onclick = () => {
      if (b.dataset.a === 'del') files.splice(i, 1);
      if (b.dataset.a === 'up' && i > 0) [files[i - 1], files[i]] = [files[i], files[i - 1]];
      if (b.dataset.a === 'down' && i < files.length - 1) [files[i + 1], files[i]] = [files[i], files[i + 1]];
      render(); onFilesChanged();
    });
    list.appendChild(li);
  });
  runBtn.disabled = files.length === 0;
}
function addFiles(newFiles) {
  errEl.textContent = ''; results.innerHTML = '';
  const arr = Array.from(newFiles);
  files = fileInput.multiple ? files.concat(arr) : arr.slice(0, 1);
  render(); onFilesChanged();
}
fileInput.addEventListener('change', () => { addFiles(fileInput.files); fileInput.value = ''; });
['dragover', 'dragenter'].forEach(ev => dropzone.addEventListener(ev, e => { e.preventDefault(); dropzone.classList.add('drag'); }));
['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => { e.preventDefault(); dropzone.classList.remove('drag'); }));
dropzone.addEventListener('drop', e => addFiles(e.dataTransfer.files));

/* ---------- helper ---------- */
function addResult(blob, name) {
  const div = document.createElement('div');
  div.className = 'card result-file';
  div.innerHTML = `<span>✅ ${esc(name)} <span class="muted small">(${kb(blob.size)})</span></span>`;
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob); a.download = name; a.className = 'btn btn-primary btn-sm'; a.textContent = 'Download';
  div.appendChild(a);
  results.appendChild(div);
  showResultPreview(blob, name, div).catch(() => {});
}
// Pratinjau hasil sebelum di-download
async function showResultPreview(blob, name, card) {
  const box = document.createElement('div');
  box.className = 'result-preview';
  if (blob.type === 'application/pdf' || /\.pdf$/i.test(name)) {
    const pdf = await pdfjsLib.getDocument({ data: new Uint8Array(await blob.arrayBuffer()) }).promise;
    const n = Math.min(pdf.numPages, 12);
    for (let i = 1; i <= n; i++) {
      const { canvas } = await renderPage(pdf, i, 0.45);
      canvas.className = 'result-thumb'; canvas.title = 'Page ' + i;
      canvas.onclick = () => openLightbox(canvas.toDataURL('image/jpeg', 0.9), pdf, i);
      box.appendChild(canvas);
    }
    if (pdf.numPages > n) box.insertAdjacentHTML('beforeend', `<span class="small muted">+${pdf.numPages - n} more pages</span>`);
  } else if (blob.type.startsWith('image/')) {
    const img = new Image(); img.src = URL.createObjectURL(blob); img.className = 'result-thumb';
    img.onclick = () => openLightbox(img.src);
    box.appendChild(img);
  } else if (/\.(md|txt)$/i.test(name)) {
    const pre = document.createElement('pre'); pre.className = 'result-text';
    pre.textContent = (await blob.text()).slice(0, 1500);
    box.appendChild(pre);
  } else return;
  card.after(box);
}
// Lihat halaman lebih besar
async function openLightbox(src, pdf, pageNo) {
  const lb = document.createElement('div');
  lb.className = 'lightbox';
  lb.innerHTML = `<img alt="Preview">`;
  lb.onclick = () => lb.remove();
  document.body.appendChild(lb);
  lb.firstChild.src = src;
  if (pdf) { const { canvas } = await renderPage(pdf, pageNo, 1.6); lb.firstChild.src = canvas.toDataURL('image/jpeg', 0.92); }
}
const pdfBlob = bytes => new Blob([bytes], { type: 'application/pdf' });
// Cek isi file benar-benar PDF (diawali %PDF), bukan cuma namanya
async function pdfBytes(f) {
  const buf = await f.arrayBuffer();
  if (!buf.byteLength) throw new Error(`"${f.name}" is empty (0 KB). Try downloading it again.`);
  const head = new TextDecoder('latin1').decode(new Uint8Array(buf, 0, Math.min(1024, buf.byteLength)));
  if (!head.includes('%PDF')) throw new Error(`"${f.name}" isn’t a real PDF (it may be a renamed file or a broken download). Open it in Chrome/Edge and save it as a PDF again.`);
  return buf;
}
const loadPdfLib = async f => {
  const buf = await pdfBytes(f);
  try { return await PDFDocument.load(buf, { ignoreEncryption: true }); }
  catch (e) { throw new Error(`"${f.name}" is damaged or unreadable. Try saving the PDF again.`); }
};
const loadPdfJs = async f => pdfjsLib.getDocument({ data: await pdfBytes(f) }).promise;

async function renderPage(pdf, n, scale) {
  const page = await pdf.getPage(n);
  const vp = page.getViewport({ scale });
  const c = document.createElement('canvas');
  c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
  await page.render({ canvasContext: ctx, viewport: vp }).promise;
  return { canvas: c, page, vp };
}
const canvasBlob = (c, type = 'image/jpeg', q = 0.85) => new Promise(r => c.toBlob(r, type, q));

// Ubah setiap halaman jadi gambar lalu susun ulang jadi PDF (untuk kompres & samarkan)
async function rasterize(file, scale, quality, beforeSave) {
  const pdf = await loadPdfJs(file);
  const out = await PDFDocument.create();
  for (let i = 1; i <= pdf.numPages; i++) {
    setStatus(`Processing page ${i} of ${pdf.numPages}...`);
    const { canvas, page, vp } = await renderPage(pdf, i, scale);
    if (beforeSave) await beforeSave(canvas, page, vp);
    const img = await out.embedJpg(await (await canvasBlob(canvas, 'image/jpeg', quality)).arrayBuffer());
    const base = page.getViewport({ scale: 1 });
    out.addPage([base.width, base.height]).drawImage(img, { x: 0, y: 0, width: base.width, height: base.height });
  }
  return out.save();
}

function loadImage(file) {
  return new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error(`${file.name} isn’t a valid image`));
    img.src = URL.createObjectURL(file);
  });
}
async function imageToBlob(file, type, quality) {
  const img = await loadImage(file);
  const c = document.createElement('canvas');
  c.width = img.naturalWidth; c.height = img.naturalHeight;
  const ctx = c.getContext('2d');
  if (type === 'image/jpeg') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); }
  ctx.drawImage(img, 0, 0);
  return canvasBlob(c, type, quality);
}
function parsePages(text, total) {
  const pages = new Set();
  text.split(',').map(s => s.trim()).filter(Boolean).forEach(part => {
    const [a, b] = part.split('-').map(n => parseInt(n, 10));
    const end = isNaN(b) ? a : b;
    for (let p = a; p <= end; p++) if (p >= 1 && p <= total) pages.add(p - 1);
  });
  return [...pages].sort((x, y) => x - y);
}
const hexToRgb = hex => { const n = parseInt(hex.slice(1), 16); return rgb((n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255); };
async function extractLines(pdf) {
  const pages = [];
  for (let i = 1; i <= pdf.numPages; i++) {
    const tc = await (await pdf.getPage(i)).getTextContent();
    const rows = new Map();
    tc.items.forEach(it => {
      if (!it.str.trim()) return;
      const y = Math.round(it.transform[5]);
      const key = [...rows.keys()].find(k => Math.abs(k - y) <= 2) ?? y;
      if (!rows.has(key)) rows.set(key, []);
      rows.get(key).push(it);
    });
    const lines = [...rows.entries()].sort((a, b) => b[0] - a[0]).map(([, items]) => {
      items.sort((a, b) => a.transform[4] - b.transform[4]);
      return { text: items.map(i => i.str).join(' ').replace(/\s+/g, ' ').trim(), size: Math.max(...items.map(i => i.height || 0)) };
    });
    pages.push(lines);
  }
  return pages;
}

/* ---------- workspace interaktif (pratinjau halaman) ---------- */
let organize = [];     // untuk atur-pdf: [{index, rotate}]
let placements = [];   // untuk edit & tanda tangan: [{page, rx, ry, ...}]
let preview = { pdf: null, page: 1 };

async function onFilesChanged() {
  workspace.innerHTML = '';
  organize = []; placements = [];
  if (!files.length) return;
  try {
    if (tool === 'atur-pdf') await buildOrganizer();
    else if (tool === 'edit-pdf' || tool === 'tanda-tangan') await buildPlacer();
    else if (tool === 'potong-pdf') await buildCropper();
    else if (tool === 'samarkan-pdf') await buildRedactor();
    else await buildGallery();
  } catch (e) { errEl.textContent = 'Couldn’t read the PDF. It may be damaged or password-protected.'; }
}

async function buildOrganizer() {
  const pdf = await loadPdfJs(files[0]);
  organize = Array.from({ length: pdf.numPages }, (_, i) => ({ index: i, rotate: 0 }));
  const thumbs = [];
  setStatus('Preparing page preview...');
  for (let i = 1; i <= pdf.numPages; i++) thumbs.push((await renderPage(pdf, i, 0.35)).canvas.toDataURL('image/jpeg', 0.7));
  setStatus('');
  const draw = () => {
    workspace.innerHTML = '<div class="thumb-grid"></div>';
    const grid = workspace.firstChild;
    organize.forEach((p, pos) => {
      const d = document.createElement('div');
      d.className = 'thumb';
      d.innerHTML = `<div class="thumb-img"><img src="${thumbs[p.index]}" style="transform:rotate(${p.rotate}deg)" alt="Page ${p.index + 1}"></div>
        <span class="small">Page ${p.index + 1}</span>
        <div class="file-actions"><button data-a="l" aria-label="Move left">←</button><button data-a="r" aria-label="Move right">→</button><button data-a="rot" aria-label="Rotate">⟳</button><button data-a="del" aria-label="Remove">✕</button></div>`;
      d.querySelectorAll('button').forEach(b => b.onclick = () => {
        const a = b.dataset.a;
        if (a === 'l' && pos > 0) [organize[pos - 1], organize[pos]] = [organize[pos], organize[pos - 1]];
        if (a === 'r' && pos < organize.length - 1) [organize[pos + 1], organize[pos]] = [organize[pos], organize[pos + 1]];
        if (a === 'rot') p.rotate = (p.rotate + 90) % 360;
        if (a === 'del') organize.splice(pos, 1);
        draw();
      });
      grid.appendChild(d);
    });
  };
  draw();
}

async function buildPlacer() {
  preview.pdf = await loadPdfJs(files[0]);
  preview.page = 1;
  workspace.innerHTML = `
    <div class="placer-bar">
      <button type="button" class="btn btn-ghost btn-sm" id="prevPage">←</button>
      <span class="small" id="pageLabel"></span>
      <button type="button" class="btn btn-ghost btn-sm" id="nextPage">→</button>
      <button type="button" class="btn btn-ghost btn-sm" id="undoPlace">Undo last</button>
    </div>
    <div class="placer" id="placer"></div>`;
  $('prevPage').onclick = () => { if (preview.page > 1) { preview.page--; drawPlacer(); } };
  $('nextPage').onclick = () => { if (preview.page < preview.pdf.numPages) { preview.page++; drawPlacer(); } };
  $('undoPlace').onclick = () => { placements.pop(); drawPlacer(); };
  drawPlacer();
}

async function drawPlacer() {
  const box = $('placer');
  $('pageLabel').textContent = `Page ${preview.page} of ${preview.pdf.numPages}`;
  const { canvas } = await renderPage(preview.pdf, preview.page, 1.2);
  canvas.className = 'placer-canvas';
  box.innerHTML = '';
  box.appendChild(canvas);
  placements.filter(p => p.page === preview.page).forEach(p => {
    const m = document.createElement('div');
    m.className = 'marker';
    m.style.left = p.rx * 100 + '%'; m.style.top = p.ry * 100 + '%';
    if (p.type === 'sig') { m.innerHTML = `<img src="${p.dataUrl}" style="width:${p.width * canvas.clientWidth}px">`; m.classList.add('marker-center'); }
    else { m.textContent = p.text; m.style.color = p.color; m.style.fontSize = (p.size * canvas.clientWidth / canvas.width * 1.2) + 'px'; }
    box.appendChild(m);
  });
  canvas.onclick = e => {
    const r = canvas.getBoundingClientRect();
    const rx = (e.clientX - r.left) / r.width, ry = (e.clientY - r.top) / r.height;
    if (tool === 'edit-pdf') {
      const text = $('optText').value.trim();
      if (!text) { errEl.textContent = 'Type your text first.'; return; }
      placements.push({ type: 'text', page: preview.page, rx, ry, text, size: +$('optSize').value || 16, color: $('optColor').value });
    } else {
      if (sigEmpty) { errEl.textContent = 'Draw your signature in the box first.'; return; }
      placements.push({ type: 'sig', page: preview.page, rx, ry, dataUrl: trimmedSignature(), width: +$('sigWidth').value / 100 });
    }
    errEl.textContent = '';
    drawPlacer();
  };
}

/* ---------- pratinjau file yang dipilih ---------- */
async function buildGallery() {
  const isPdf = f => f.type === 'application/pdf' || /\.pdf$/i.test(f.name);
  const isImg = f => f.type.startsWith('image/');
  if (!files.some(f => isPdf(f) || isImg(f))) return;
  workspace.innerHTML = '<p class="small muted">Preview — click a page to enlarge</p><div class="gallery"></div>';
  const g = workspace.querySelector('.gallery');
  const many = files.length > 1;
  for (const f of files) {
    if (isImg(f)) {
      const img = new Image(); img.src = URL.createObjectURL(f); img.className = 'result-thumb'; img.title = f.name;
      img.onclick = () => openLightbox(img.src);
      g.appendChild(img); continue;
    }
    if (!isPdf(f)) continue;
    const pdf = await loadPdfJs(f);
    const n = many ? 1 : Math.min(pdf.numPages, 24);
    for (let i = 1; i <= n; i++) {
      const { canvas } = await renderPage(pdf, i, 0.35);
      const fig = document.createElement('figure');
      fig.className = 'gal-item';
      canvas.className = 'result-thumb';
      canvas.onclick = () => openLightbox(canvas.toDataURL(), pdf, i);
      fig.appendChild(canvas);
      fig.insertAdjacentHTML('beforeend', `<figcaption class="small muted">${many ? esc(f.name) + ' · ' + pdf.numPages + ' pages' : 'Page ' + i}</figcaption>`);
      g.appendChild(fig);
    }
    if (!many && pdf.numPages > n) g.insertAdjacentHTML('beforeend', `<span class="small muted">+${pdf.numPages - n} more pages</span>`);
  }
}

/* ---------- crop: kotak yang bisa ditarik & digeser ---------- */
let crop = { x: 0.06, y: 0.06, w: 0.88, h: 0.88 };
async function buildCropper() {
  preview.pdf = await loadPdfJs(files[0]);
  preview.page = 1;
  crop = { x: 0.06, y: 0.06, w: 0.88, h: 0.88 };
  workspace.innerHTML = `
    <div class="placer-bar">
      <button type="button" class="btn btn-ghost btn-sm" id="prevPage">←</button>
      <span class="small" id="pageLabel"></span>
      <button type="button" class="btn btn-ghost btn-sm" id="nextPage">→</button>
      <button type="button" class="btn btn-ghost btn-sm" id="cropReset">Reset</button>
    </div>
    <div class="placer cropper" id="placer"></div>`;
  $('prevPage').onclick = () => { if (preview.page > 1) { preview.page--; drawCropper(); } };
  $('nextPage').onclick = () => { if (preview.page < preview.pdf.numPages) { preview.page++; drawCropper(); } };
  $('cropReset').onclick = () => { crop = { x: 0, y: 0, w: 1, h: 1 }; drawCropper(); };
  await drawCropper();
}
async function drawCropper() {
  const box = $('placer');
  $('pageLabel').textContent = `Page ${preview.page} of ${preview.pdf.numPages}`;
  const { canvas } = await renderPage(preview.pdf, preview.page, 1.2);
  canvas.className = 'placer-canvas';
  box.innerHTML = '';
  box.appendChild(canvas);
  const sel = document.createElement('div');
  sel.className = 'crop-box';
  sel.innerHTML = ['nw', 'ne', 'sw', 'se', 'n', 's', 'e', 'w'].map(h => `<span class="crop-h crop-${h}" data-h="${h}"></span>`).join('');
  box.appendChild(sel);
  const place = () => { Object.assign(sel.style, { left: crop.x * 100 + '%', top: crop.y * 100 + '%', width: crop.w * 100 + '%', height: crop.h * 100 + '%' }); };
  place();
  sel.onpointerdown = e => {
    e.preventDefault();
    const h = e.target.dataset.h || 'move';
    const r = canvas.getBoundingClientRect();
    const start = { ...crop }, sx = e.clientX, sy = e.clientY;
    const min = 0.03, clamp = (v, a, b) => Math.max(a, Math.min(b, v));
    const move = ev => {
      const dx = (ev.clientX - sx) / r.width, dy = (ev.clientY - sy) / r.height;
      let { x, y, w, h: hh } = start;
      if (h === 'move') { x = clamp(x + dx, 0, 1 - w); y = clamp(y + dy, 0, 1 - hh); }
      if (h.includes('w')) { const nx = clamp(x + dx, 0, x + w - min); w += x - nx; x = nx; }
      if (h.includes('e')) w = clamp(w + dx, min, 1 - x);
      if (h.includes('n')) { const ny = clamp(y + dy, 0, y + hh - min); hh += y - ny; y = ny; }
      if (h.includes('s')) hh = clamp(hh + dy, min, 1 - y);
      crop = { x, y, w, h: hh }; place();
    };
    const up = () => { window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', up); };
    window.addEventListener('pointermove', move); window.addEventListener('pointerup', up);
  };
}

/* ---------- redact: cari kata / frasa persis + pratinjau ---------- */
let redact = {};          // { [page]: [{x,y,w,h,on}] } dalam rasio halaman
let redactOcr = {};       // cache hasil OCR per halaman
let redactTimer = null;
async function buildRedactor() {
  preview.pdf = await loadPdfJs(files[0]);
  preview.page = 1; redact = {}; redactOcr = {};
  workspace.innerHTML = `
    <div class="placer-bar">
      <button type="button" class="btn btn-ghost btn-sm" id="prevPage">←</button>
      <span class="small" id="pageLabel"></span>
      <button type="button" class="btn btn-ghost btn-sm" id="nextPage">→</button>
      <span class="small muted" id="redactCount"></span>
    </div>
    <div class="placer" id="placer"></div>`;
  $('prevPage').onclick = () => { if (preview.page > 1) { preview.page--; drawRedactor(); } };
  $('nextPage').onclick = () => { if (preview.page < preview.pdf.numPages) { preview.page++; drawRedactor(); } };
  const inp = $('optWords');
  inp.oninput = () => { clearTimeout(redactTimer); redactTimer = setTimeout(findRedactions, 450); };
  await findRedactions();
}
// Posisi huruf ke-n dalam teks, diukur dengan lebar huruf sungguhan (bukan dibagi rata)
const _measure = document.createElement('canvas').getContext('2d');
function textFrac(str, n, fontName) {
  if (n <= 0) return 0;
  if (n >= str.length) return 1;
  const serif = /times|serif|roman|georgia|cambria/i.test(fontName || '') && !/sans/i.test(fontName || '');
  _measure.font = `100px ${serif ? '"Times New Roman", Times, serif' : 'Helvetica, Arial, sans-serif'}`;
  const full = _measure.measureText(str).width;
  return full ? _measure.measureText(str.slice(0, n)).width / full : n / str.length;
}
function phraseRegex() {
  const phrases = $('optWords').value.split(',').map(w => w.trim()).filter(Boolean);
  if (!phrases.length) return null;
  const parts = phrases.map(p => p.split(/\s+/).map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('\\s+'));
  return new RegExp(`(?<![\\p{L}\\p{N}])(?:${parts.join('|')})(?![\\p{L}\\p{N}])`, 'giu');
}
async function findRedactions() {
  const re = phraseRegex();
  redact = {};
  if (!re) { $('redactCount').textContent = ''; return drawRedactor(); }
  const pdf = preview.pdf;
  for (let n = 1; n <= pdf.numPages; n++) {
    const page = await pdf.getPage(n);
    const vp = page.getViewport({ scale: 1 });
    const tc = await page.getTextContent();
    const items = tc.items.filter(it => it.str && it.str.trim());
    const fam = it => (tc.styles[it.fontName] || {}).fontFamily || '';
    const rects = [];
    if (items.length) {
      let full = '', map = [];
      items.forEach(it => { map.push({ it, start: full.length }); full += it.str + ' '; });
      for (const m of full.matchAll(re)) {
        const ms = m.index, me = m.index + m[0].length;
        map.forEach(({ it, start }) => {
          const end = start + it.str.length;
          if (me <= start || ms >= end) return;
          const a = Math.max(ms, start) - start, b = Math.min(me, end) - start, L = it.str.length;
          const x = it.transform[4], y = it.transform[5], h = it.height || Math.abs(it.transform[3]) || 10;
          const fa = textFrac(it.str, a, fam(it)), fb = textFrac(it.str, b, fam(it));
          const [x1, y1, x2, y2] = vp.convertToViewportRectangle([x + it.width * fa, y - h * 0.25, x + it.width * fb, y + h]);
          rects.push({ x: Math.min(x1, x2) / vp.width, y: Math.min(y1, y2) / vp.height, w: Math.abs(x2 - x1) / vp.width, h: Math.abs(y2 - y1) / vp.height, on: true });
        });
      }
    } else {
      // Halaman hasil scan: baca pakai OCR (sekali per halaman, lalu disimpan)
      if (!redactOcr[n]) {
        setStatus(`Page ${n} is a scan, reading the text (OCR)... may take 10–20 seconds`);
        if (!window._ocrWorker) window._ocrWorker = await Tesseract.createWorker('ind+eng');
        const { canvas } = await renderPage(pdf, n, 2);
        const { data } = await window._ocrWorker.recognize(canvas, {}, { blocks: true });
        const ws = (data.words && data.words.length) ? data.words : (data.blocks || []).flatMap(b => b.paragraphs.flatMap(p => p.lines.flatMap(l => l.words)));
        redactOcr[n] = { words: ws.map(w => ({ t: w.text, b: w.bbox })), W: canvas.width, H: canvas.height };
        setStatus('');
      }
      const { words, W, H } = redactOcr[n];
      let full = '', map = [];
      words.forEach(w => { map.push({ w, start: full.length }); full += w.t + ' '; });
      for (const m of full.matchAll(re)) {
        const ms = m.index, me = m.index + m[0].length;
        map.forEach(({ w, start }) => {
          if (me <= start || ms >= start + w.t.length) return;
          rects.push({ x: (w.b.x0 - 4) / W, y: (w.b.y0 - 4) / H, w: (w.b.x1 - w.b.x0 + 8) / W, h: (w.b.y1 - w.b.y0 + 8) / H, on: true });
        });
      }
    }
    if (rects.length) redact[n] = rects;
  }
  const total = Object.values(redact).flat().length, pages = Object.keys(redact).length;
  $('redactCount').textContent = total ? `${total} matches on ${pages} page${pages > 1 ? 's' : ''} · click a box to keep it visible` : 'No exact matches yet';
  if (total && !redact[preview.page]) preview.page = +Object.keys(redact)[0];
  drawRedactor();
}
async function drawRedactor() {
  const box = $('placer');
  if (!box) return;
  $('pageLabel').textContent = `Page ${preview.page} of ${preview.pdf.numPages}`;
  const { canvas } = await renderPage(preview.pdf, preview.page, 1.2);
  canvas.className = 'placer-canvas';
  box.innerHTML = '';
  box.appendChild(canvas);
  (redact[preview.page] || []).forEach(r => {
    const d = document.createElement('div');
    d.className = 'redact-box' + (r.on ? '' : ' off');
    Object.assign(d.style, { left: r.x * 100 + '%', top: r.y * 100 + '%', width: r.w * 100 + '%', height: r.h * 100 + '%' });
    d.title = r.on ? 'Will be blacked out — click to keep visible' : 'Will stay visible — click to black out';
    d.onclick = () => { r.on = !r.on; drawRedactor(); };
    box.appendChild(d);
  });
}

/* ---------- papan tanda tangan ---------- */
let sigEmpty = true;
const pad = $('sigPad');
if (pad) {
  const ctx = pad.getContext('2d');
  ctx.lineWidth = 2.5; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111';
  let drawing = false;
  const pos = e => { const r = pad.getBoundingClientRect(); const t = e.touches ? e.touches[0] : e; return [(t.clientX - r.left) * pad.width / r.width, (t.clientY - r.top) * pad.height / r.height]; };
  const start = e => { e.preventDefault(); drawing = true; ctx.beginPath(); ctx.moveTo(...pos(e)); };
  const move = e => { if (!drawing) return; e.preventDefault(); ctx.lineTo(...pos(e)); ctx.stroke(); sigEmpty = false; };
  const end = () => (drawing = false);
  pad.addEventListener('mousedown', start); pad.addEventListener('mousemove', move); window.addEventListener('mouseup', end);
  pad.addEventListener('touchstart', start, { passive: false }); pad.addEventListener('touchmove', move, { passive: false }); pad.addEventListener('touchend', end);
  $('sigClear').onclick = () => { ctx.clearRect(0, 0, pad.width, pad.height); sigEmpty = true; };
  const w = $('sigWidth');
  w.oninput = () => ($('sigWidthLabel').textContent = w.value + '%');
}
function trimmedSignature() {
  const ctx = pad.getContext('2d');
  const { data, width, height } = ctx.getImageData(0, 0, pad.width, pad.height);
  let x1 = width, y1 = height, x2 = 0, y2 = 0;
  for (let y = 0; y < height; y++) for (let x = 0; x < width; x++) if (data[(y * width + x) * 4 + 3] > 0) {
    x1 = Math.min(x1, x); y1 = Math.min(y1, y); x2 = Math.max(x2, x); y2 = Math.max(y2, y);
  }
  const c = document.createElement('canvas');
  c.width = Math.max(1, x2 - x1 + 8); c.height = Math.max(1, y2 - y1 + 8);
  c.getContext('2d').drawImage(pad, x1 - 4, y1 - 4, c.width, c.height, 0, 0, c.width, c.height);
  return c.toDataURL('image/png');
}

const q = $('optQuality');
q?.addEventListener('input', () => ($('qualityLabel').textContent = q.value + '%'));

/* ---------- pekerjaan tiap alat ---------- */
const jobs = {
  'gabung-pdf': async () => {
    if (files.length < 2) throw new Error('Select at least 2 PDF files to merge.');
    const out = await PDFDocument.create();
    for (const f of files) {
      const src = await loadPdfLib(f);
      (await out.copyPages(src, src.getPageIndices())).forEach(p => out.addPage(p));
    }
    addResult(pdfBlob(await out.save()), 'merged-galbim.pdf');
  },

  'pisah-pdf': async () => {
    const src = await loadPdfLib(files[0]);
    const text = $('optPages').value;
    if (!text.trim()) throw new Error(`Enter the pages to extract (this PDF has ${src.getPageCount()} pages).`);
    const idx = parsePages(text, src.getPageCount());
    if (!idx.length) throw new Error(`Invalid page number. This PDF only has ${src.getPageCount()} pages.`);
    const out = await PDFDocument.create();
    (await out.copyPages(src, idx)).forEach(p => out.addPage(p));
    addResult(pdfBlob(await out.save()), `${baseName(files[0].name)}-pages-${text.replace(/\s/g, '').replace(/,/g, '_')}.pdf`);
  },

  'atur-pdf': async () => {
    if (!organize.length) throw new Error('All pages were deleted. Keep at least one.');
    const src = await loadPdfLib(files[0]);
    const out = await PDFDocument.create();
    const pages = await out.copyPages(src, organize.map(p => p.index));
    pages.forEach((p, i) => {
      if (organize[i].rotate) p.setRotation(degrees((p.getRotation().angle + organize[i].rotate) % 360));
      out.addPage(p);
    });
    addResult(pdfBlob(await out.save()), `${baseName(files[0].name)}-organized.pdf`);
  },

  'putar-pdf': async () => {
    const doc = await loadPdfLib(files[0]);
    const add = +$('optRotate').value;
    doc.getPages().forEach(p => p.setRotation(degrees((p.getRotation().angle + add) % 360)));
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-rotated.pdf`);
  },

  'potong-pdf': async () => {
    const doc = await loadPdfLib(files[0]);
    const pdf = preview.pdf || await loadPdfJs(files[0]);
    const all = $('cropAll') ? $('cropAll').checked : true;
    const pages = doc.getPages();
    for (let n = 1; n <= pages.length; n++) {
      if (!all && n !== preview.page) continue;
      const vp = (await pdf.getPage(n)).getViewport({ scale: 1 });
      const [ax, ay] = vp.convertToPdfPoint(crop.x * vp.width, crop.y * vp.height);
      const [bx, by] = vp.convertToPdfPoint((crop.x + crop.w) * vp.width, (crop.y + crop.h) * vp.height);
      const x = Math.min(ax, bx), y = Math.min(ay, by), w = Math.abs(bx - ax), h = Math.abs(by - ay);
      pages[n - 1].setCropBox(x, y, w, h);
      pages[n - 1].setMediaBox(x, y, w, h);
    }
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-cropped.pdf`);
  },

  'kompres-pdf': async () => {
    const level = { kuat: [1.0, 0.5], sedang: [1.4, 0.65], ringan: [2.0, 0.8] }[$('optLevel').value];
    const bytes = await rasterize(files[0], level[0], level[1]);
    const before = files[0].size, after = bytes.length;
    addResult(pdfBlob(bytes), `${baseName(files[0].name)}-compressed.pdf`);
    setStatus(after < before ? `Saved ${Math.round((1 - after / before) * 100)}% (${kb(before)} → ${kb(after)})` : 'This PDF is already small, so compressing won’t help. Just use the original.');
  },

  'ocr-pdf': async () => {
    const pdf = await loadPdfJs(files[0]);
    const worker = await Tesseract.createWorker('ind+eng');
    let text = '';
    try {
      for (let i = 1; i <= pdf.numPages; i++) {
        setStatus(`Reading page ${i} of ${pdf.numPages}... (the first run is slower while language data downloads)`);
        const { canvas } = await renderPage(pdf, i, 2);
        const { data } = await worker.recognize(canvas);
        text += `===== Page ${i} =====\n${data.text.trim()}\n\n`;
      }
    } finally { await worker.terminate(); }
    addResult(new Blob([text], { type: 'text/plain' }), `${baseName(files[0].name)}-ocr.txt`);
    setStatus('');
  },

  'jpg-ke-pdf': async () => {
    const out = await PDFDocument.create();
    for (const f of files) {
      let img;
      if (f.type === 'image/png') img = await out.embedPng(await f.arrayBuffer());
      else if (f.type === 'image/jpeg') img = await out.embedJpg(await f.arrayBuffer());
      else img = await out.embedJpg(await (await imageToBlob(f, 'image/jpeg', 0.92)).arrayBuffer());
      out.addPage([img.width, img.height]).drawImage(img, { x: 0, y: 0, width: img.width, height: img.height });
    }
    addResult(pdfBlob(await out.save()), 'images-galbim.pdf');
  },

  'pdf-ke-jpg': async () => {
    const pdf = await loadPdfJs(files[0]);
    for (let i = 1; i <= pdf.numPages; i++) {
      setStatus(`Converting page ${i} of ${pdf.numPages}...`);
      const { canvas } = await renderPage(pdf, i, 2);
      addResult(await canvasBlob(canvas, 'image/jpeg', 0.9), `${baseName(files[0].name)}-page-${i}.jpg`);
    }
  },

  'pdf-ke-markdown': async () => {
    const pages = await extractLines(await loadPdfJs(files[0]));
    const sizes = pages.flat().map(l => l.size).filter(Boolean).sort((a, b) => a - b);
    const median = sizes[Math.floor(sizes.length / 2)] || 10;
    const md = pages.map(lines => lines.map(l => {
      if (l.size > median * 1.5) return `\n# ${l.text}\n`;
      if (l.size > median * 1.18) return `\n## ${l.text}\n`;
      if (/^[•·▪◦-]\s*/.test(l.text)) return '- ' + l.text.replace(/^[•·▪◦-]\s*/, '');
      return l.text;
    }).join('\n')).join('\n\n---\n\n').replace(/\n{3,}/g, '\n\n').trim();
    if (!md) throw new Error('There’s no text in this PDF. If it’s a scan, run OCR PDF first.');
    addResult(new Blob([md], { type: 'text/markdown' }), `${baseName(files[0].name)}.md`);
  },

  'edit-pdf': async () => {
    if (!placements.length) throw new Error('Click the page preview to place your text first.');
    const doc = await loadPdfLib(files[0]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    placements.forEach(p => {
      const page = doc.getPage(p.page - 1);
      const { width, height } = page.getSize();
      page.drawText(p.text, { x: p.rx * width, y: height - p.ry * height - p.size * 0.8, size: p.size, font, color: hexToRgb(p.color) });
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-edited.pdf`);
  },

  'tanda-tangan': async () => {
    if (!placements.length) throw new Error('Click the page preview to place your signature first.');
    const doc = await loadPdfLib(files[0]);
    for (const p of placements) {
      const img = await doc.embedPng(p.dataUrl);
      const page = doc.getPage(p.page - 1);
      const { width, height } = page.getSize();
      const w = width * p.width, h = w * img.height / img.width;
      page.drawImage(img, { x: p.rx * width - w / 2, y: height - p.ry * height - h / 2, width: w, height: h });
    }
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-signed.pdf`);
  },

  'tanda-air': async () => {
    const text = $('optText').value.trim();
    if (!text) throw new Error('Enter the watermark text first.');
    const doc = await loadPdfLib(files[0]);
    const font = await doc.embedFont(StandardFonts.HelveticaBold);
    const size = +$('optSize').value || 60, opacity = (+$('optOpacity').value || 20) / 100;
    const tw = font.widthOfTextAtSize(text, size);
    doc.getPages().forEach(p => {
      const { width, height } = p.getSize();
      p.drawText(text, { x: width / 2 - tw / 2 * 0.707 + size * 0.25, y: height / 2 - tw / 2 * 0.707 - size * 0.25, size, font, rotate: degrees(45), color: rgb(0.5, 0.5, 0.5), opacity });
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-watermark.pdf`);
  },

  'nomor-halaman': async () => {
    const doc = await loadPdfLib(files[0]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    const pos = $('optPos').value, fmt = $('optFormat').value, start = +$('optStart').value || 0;
    const pages = doc.getPages(), size = 11;
    pages.forEach((p, i) => {
      const n = start + i;
      const label = fmt === 'hal' ? `Page ${n} of ${pages.length + start - 1}` : String(n);
      const { width, height } = p.getSize();
      const tw = font.widthOfTextAtSize(label, size);
      const x = pos === 'bc' ? width / 2 - tw / 2 : width - tw - 36;
      const y = pos === 'tr' ? height - 30 : 22;
      p.drawText(label, { x, y, size, font, color: rgb(0.2, 0.2, 0.2) });
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-numbered.pdf`);
  },

  'samarkan-pdf': async () => {
    if (!phraseRegex()) throw new Error('Enter the words to redact.');
    const active = Object.fromEntries(Object.entries(redact).map(([n, rs]) => [n, rs.filter(r => r.on)]).filter(([, rs]) => rs.length));
    const hits = Object.values(active).flat().length;
    if (!hits) throw new Error('Nothing selected to redact. Check the spelling, or click the boxes in the preview to turn them back on.');
    const bytes = await rasterize(files[0], 2, 0.9, async (canvas, page) => {
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#000';
      (active[page.pageNumber] || []).forEach(r => ctx.fillRect(r.x * canvas.width - 2, r.y * canvas.height - 2, r.w * canvas.width + 4, r.h * canvas.height + 4));
    });
    addResult(pdfBlob(bytes), `${baseName(files[0].name)}-redacted.pdf`);
    setStatus(`${hits} areas redacted. Check the preview below before downloading.`);
  },

  'bandingkan-pdf': async () => {
    if (files.length !== 2) throw new Error('Select exactly 2 PDF files: the old file, then the new one.');
    const [a, b] = await Promise.all(files.map(async f => (await extractLines(await loadPdfJs(f))).flat().map(l => l.text)));
    const setA = new Set(a), setB = new Set(b);
    const removed = a.filter(l => !setB.has(l)), added = b.filter(l => !setA.has(l));
    const li = (arr, cls, sign) => arr.length ? arr.map(l => `<li class="${cls}">${sign} ${esc(l)}</li>`).join('') : '<li class="muted">None</li>';
    results.innerHTML = `<div class="card">
      <h3>Comparison result</h3>
      <p class="small muted">${removed.length} lines removed · ${added.length} lines added · ${a.length - removed.length} lines unchanged</p>
      <h4 class="diff-title">In ${esc(files[0].name)}, removed in the new version</h4><ul class="diff">${li(removed, 'del', '−')}</ul>
      <h4 class="diff-title">New in ${esc(files[1].name)}</h4><ul class="diff">${li(added, 'add', '+')}</ul>
    </div>`;
  },

  'ubah-gambar': async () => {
    const type = $('optFormat').value;
    const ext = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' }[type];
    for (const f of files) addResult(await imageToBlob(f, type, 0.92), `${baseName(f.name)}.${ext}`);
  },

  'kompres-gambar': async () => {
    const quality = parseInt(q.value, 10) / 100;
    let bigger = 0;
    for (const f of files) {
      const type = f.type === 'image/png' ? 'image/webp' : 'image/jpeg';
      const out = await imageToBlob(f, type, quality);
      if (out.size >= f.size) { bigger++; addResult(f, f.name); continue; }
      addResult(out, `${baseName(f.name)}-small.${type === 'image/webp' ? 'webp' : 'jpg'}`);
    }
    if (bigger) setStatus(`${bigger} image(s) were already well compressed, so the original file is kept. Try a lower quality.`);
  },
};

// Alat Office: kirim file ke server (LibreOffice)
async function officeJob() {
  const fd = new FormData();
  fd.append('file', files[0]);
  setStatus('Uploading and converting... (may take 10–30 seconds)');
  const res = await fetch(`/api/office/${tool}`, {
    method: 'POST', body: fd,
    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
  });
  if (!res.ok) {
    let msg = 'Conversion failed.';
    try { const j = await res.json(); msg = j.error || j.message || msg; if (j.detail) console.warn('Detail Office:', j.detail); } catch (e) { if (res.status === 413) msg = 'The file is too large for the server.'; }
    throw new Error(msg);
  }
  const cd = res.headers.get('Content-Disposition') || '';
  const name = (cd.match(/filename="?([^";]+)"?/) || [])[1] || 'result';
  addResult(await res.blob(), name);
}

runBtn.addEventListener('click', async () => {
  errEl.textContent = ''; setStatus('');
  if (tool !== 'bandingkan-pdf') results.innerHTML = '';
  runBtn.disabled = true; runBtn.textContent = 'Processing...';
  try { if (engine === 'office') await officeJob(); else if (jobs[tool]) await jobs[tool](); else await window.OfficeJobs[tool](files, addResult, { loadPdfJs }); if (!statusEl.textContent.includes('%') && !statusEl.textContent.includes('ditutup')) setStatus(''); }
  catch (e) {
    console.error(e);
    let msg = e.message || 'Couldn’t process the file.';
    if (engine === 'js' && /encrypt|password/i.test(msg)) msg = 'This PDF is password-protected and can’t be processed.';
    if (/WinAnsi/i.test(msg)) msg = 'The text contains unsupported characters (like emoji). Please use plain letters.';
    errEl.textContent = msg; setStatus('');
  }
  finally { runBtn.disabled = files.length === 0; runBtn.textContent = 'Process now'; }
});
