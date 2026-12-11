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
      <span class="file-actions"><button data-a="up" aria-label="Naik">↑</button><button data-a="down" aria-label="Turun">↓</button><button data-a="del" aria-label="Hapus">✕</button></span>`;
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
}
const pdfBlob = bytes => new Blob([bytes], { type: 'application/pdf' });
// Cek isi file benar-benar PDF (diawali %PDF), bukan cuma namanya
async function pdfBytes(f) {
  const buf = await f.arrayBuffer();
  if (!buf.byteLength) throw new Error(`"${f.name}" kosong (0 KB). Coba unduh ulang file-nya.`);
  const head = new TextDecoder('latin1').decode(new Uint8Array(buf, 0, Math.min(1024, buf.byteLength)));
  if (!head.includes('%PDF')) throw new Error(`"${f.name}" bukan file PDF asli (mungkin dokumen lain yang diganti nama, atau unduhannya rusak). Buka dulu di Chrome/Edge lalu simpan ulang sebagai PDF.`);
  return buf;
}
const loadPdfLib = async f => {
  const buf = await pdfBytes(f);
  try { return await PDFDocument.load(buf, { ignoreEncryption: true }); }
  catch (e) { throw new Error(`"${f.name}" rusak atau tidak bisa dibaca. Coba simpan ulang PDF-nya.`); }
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
    setStatus(`Memproses halaman ${i} dari ${pdf.numPages}...`);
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
    img.onerror = () => reject(new Error(`${file.name} bukan gambar yang valid`));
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
    if (tool === 'edit-pdf' || tool === 'tanda-tangan') await buildPlacer();
  } catch (e) { errEl.textContent = 'PDF tidak bisa dibaca. Mungkin rusak atau terkunci password.'; }
}

async function buildOrganizer() {
  const pdf = await loadPdfJs(files[0]);
  organize = Array.from({ length: pdf.numPages }, (_, i) => ({ index: i, rotate: 0 }));
  const thumbs = [];
  setStatus('Menyiapkan pratinjau halaman...');
  for (let i = 1; i <= pdf.numPages; i++) thumbs.push((await renderPage(pdf, i, 0.35)).canvas.toDataURL('image/jpeg', 0.7));
  setStatus('');
  const draw = () => {
    workspace.innerHTML = '<div class="thumb-grid"></div>';
    const grid = workspace.firstChild;
    organize.forEach((p, pos) => {
      const d = document.createElement('div');
      d.className = 'thumb';
      d.innerHTML = `<div class="thumb-img"><img src="${thumbs[p.index]}" style="transform:rotate(${p.rotate}deg)" alt="Halaman ${p.index + 1}"></div>
        <span class="small">Hal ${p.index + 1}</span>
        <div class="file-actions"><button data-a="l" aria-label="Geser kiri">←</button><button data-a="r" aria-label="Geser kanan">→</button><button data-a="rot" aria-label="Putar">⟳</button><button data-a="del" aria-label="Hapus">✕</button></div>`;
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
      <button type="button" class="btn btn-ghost btn-sm" id="undoPlace">Batalkan terakhir</button>
    </div>
    <div class="placer" id="placer"></div>`;
  $('prevPage').onclick = () => { if (preview.page > 1) { preview.page--; drawPlacer(); } };
  $('nextPage').onclick = () => { if (preview.page < preview.pdf.numPages) { preview.page++; drawPlacer(); } };
  $('undoPlace').onclick = () => { placements.pop(); drawPlacer(); };
  drawPlacer();
}

async function drawPlacer() {
  const box = $('placer');
  $('pageLabel').textContent = `Halaman ${preview.page} dari ${preview.pdf.numPages}`;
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
      if (!text) { errEl.textContent = 'Tulis teksnya dulu.'; return; }
      placements.push({ type: 'text', page: preview.page, rx, ry, text, size: +$('optSize').value || 16, color: $('optColor').value });
    } else {
      if (sigEmpty) { errEl.textContent = 'Gambar tanda tanganmu dulu di kotak.'; return; }
      placements.push({ type: 'sig', page: preview.page, rx, ry, dataUrl: trimmedSignature(), width: +$('sigWidth').value / 100 });
    }
    errEl.textContent = '';
    drawPlacer();
  };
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
    if (files.length < 2) throw new Error('Pilih minimal 2 file PDF untuk digabung.');
    const out = await PDFDocument.create();
    for (const f of files) {
      const src = await loadPdfLib(f);
      (await out.copyPages(src, src.getPageIndices())).forEach(p => out.addPage(p));
    }
    addResult(pdfBlob(await out.save()), 'gabungan-galbim.pdf');
  },

  'pisah-pdf': async () => {
    const src = await loadPdfLib(files[0]);
    const text = $('optPages').value;
    if (!text.trim()) throw new Error(`Isi halaman yang mau diambil (PDF ini punya ${src.getPageCount()} halaman).`);
    const idx = parsePages(text, src.getPageCount());
    if (!idx.length) throw new Error(`Nomor halaman tidak valid. PDF ini cuma ${src.getPageCount()} halaman.`);
    const out = await PDFDocument.create();
    (await out.copyPages(src, idx)).forEach(p => out.addPage(p));
    addResult(pdfBlob(await out.save()), `${baseName(files[0].name)}-hal-${text.replace(/\s/g, '')}.pdf`);
  },

  'atur-pdf': async () => {
    if (!organize.length) throw new Error('Semua halaman terhapus. Sisakan minimal satu.');
    const src = await loadPdfLib(files[0]);
    const out = await PDFDocument.create();
    const pages = await out.copyPages(src, organize.map(p => p.index));
    pages.forEach((p, i) => {
      if (organize[i].rotate) p.setRotation(degrees((p.getRotation().angle + organize[i].rotate) % 360));
      out.addPage(p);
    });
    addResult(pdfBlob(await out.save()), `${baseName(files[0].name)}-diatur.pdf`);
  },

  'putar-pdf': async () => {
    const doc = await loadPdfLib(files[0]);
    const add = +$('optRotate').value;
    doc.getPages().forEach(p => p.setRotation(degrees((p.getRotation().angle + add) % 360)));
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-diputar.pdf`);
  },

  'potong-pdf': async () => {
    const doc = await loadPdfLib(files[0]);
    const mm = id => Math.max(0, +$(id).value || 0) * 2.8346;
    const [t, b, l, r] = ['cropTop', 'cropBottom', 'cropLeft', 'cropRight'].map(mm);
    doc.getPages().forEach(p => {
      const { width, height } = p.getSize();
      if (l + r >= width || t + b >= height) throw new Error('Margin terlalu besar untuk ukuran halaman ini.');
      p.setCropBox(l, b, width - l - r, height - t - b);
      p.setMediaBox(l, b, width - l - r, height - t - b);
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-dipotong.pdf`);
  },

  'kompres-pdf': async () => {
    const level = { kuat: [1.0, 0.5], sedang: [1.4, 0.65], ringan: [2.0, 0.8] }[$('optLevel').value];
    const bytes = await rasterize(files[0], level[0], level[1]);
    const before = files[0].size, after = bytes.length;
    addResult(pdfBlob(bytes), `${baseName(files[0].name)}-kompres.pdf`);
    setStatus(after < before ? `Berhasil hemat ${Math.round((1 - after / before) * 100)}% (${kb(before)} → ${kb(after)})` : 'PDF ini sudah kecil, hasilnya tidak lebih kecil. Pakai file asli saja.');
  },

  'ocr-pdf': async () => {
    const pdf = await loadPdfJs(files[0]);
    const worker = await Tesseract.createWorker('ind+eng');
    let text = '';
    try {
      for (let i = 1; i <= pdf.numPages; i++) {
        setStatus(`Membaca halaman ${i} dari ${pdf.numPages}... (pertama kali agak lama karena mengunduh data bahasa)`);
        const { canvas } = await renderPage(pdf, i, 2);
        const { data } = await worker.recognize(canvas);
        text += `===== Halaman ${i} =====\n${data.text.trim()}\n\n`;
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
    addResult(pdfBlob(await out.save()), 'gambar-galbim.pdf');
  },

  'pdf-ke-jpg': async () => {
    const pdf = await loadPdfJs(files[0]);
    for (let i = 1; i <= pdf.numPages; i++) {
      setStatus(`Mengubah halaman ${i} dari ${pdf.numPages}...`);
      const { canvas } = await renderPage(pdf, i, 2);
      addResult(await canvasBlob(canvas, 'image/jpeg', 0.9), `${baseName(files[0].name)}-hal-${i}.jpg`);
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
    if (!md) throw new Error('Tidak ada teks di PDF ini. Kalau PDF hasil scan, pakai OCR PDF dulu.');
    addResult(new Blob([md], { type: 'text/markdown' }), `${baseName(files[0].name)}.md`);
  },

  'edit-pdf': async () => {
    if (!placements.length) throw new Error('Klik pada pratinjau halaman untuk menaruh teks dulu.');
    const doc = await loadPdfLib(files[0]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    placements.forEach(p => {
      const page = doc.getPage(p.page - 1);
      const { width, height } = page.getSize();
      page.drawText(p.text, { x: p.rx * width, y: height - p.ry * height - p.size * 0.8, size: p.size, font, color: hexToRgb(p.color) });
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-diedit.pdf`);
  },

  'tanda-tangan': async () => {
    if (!placements.length) throw new Error('Klik pada pratinjau halaman untuk menaruh tanda tangan dulu.');
    const doc = await loadPdfLib(files[0]);
    for (const p of placements) {
      const img = await doc.embedPng(p.dataUrl);
      const page = doc.getPage(p.page - 1);
      const { width, height } = page.getSize();
      const w = width * p.width, h = w * img.height / img.width;
      page.drawImage(img, { x: p.rx * width - w / 2, y: height - p.ry * height - h / 2, width: w, height: h });
    }
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-ttd.pdf`);
  },

  'tanda-air': async () => {
    const text = $('optText').value.trim();
    if (!text) throw new Error('Isi teks tanda airnya dulu.');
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
      const label = fmt === 'hal' ? `Halaman ${n} dari ${pages.length + start - 1}` : String(n);
      const { width, height } = p.getSize();
      const tw = font.widthOfTextAtSize(label, size);
      const x = pos === 'bc' ? width / 2 - tw / 2 : width - tw - 36;
      const y = pos === 'tr' ? height - 30 : 22;
      p.drawText(label, { x, y, size, font, color: rgb(0.2, 0.2, 0.2) });
    });
    addResult(pdfBlob(await doc.save()), `${baseName(files[0].name)}-bernomor.pdf`);
  },

  'samarkan-pdf': async () => {
    const words = $('optWords').value.split(',').map(w => w.trim().toLowerCase()).filter(Boolean);
    if (!words.length) throw new Error('Isi kata yang mau disamarkan.');
    const norm = t => t.toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');
    const targets = words.map(norm).filter(Boolean);
    let hits = 0, worker = null, usedOcr = false;
    try {
      const bytes = await rasterize(files[0], 2, 0.9, async (canvas, page, vp) => {
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#000';
        const items = (await page.getTextContent()).items.filter(it => it.str.trim());
        if (items.length) {
          // PDF berisi teks: cari langsung
          items.forEach(it => {
            if (!words.some(w => it.str.toLowerCase().includes(w))) return;
            const [x, y] = [it.transform[4], it.transform[5]];
            const h = it.height || Math.abs(it.transform[3]) || 10;
            const [x1, y1, x2, y2] = vp.convertToViewportRectangle([x, y - h * 0.25, x + it.width, y + h]);
            ctx.fillRect(Math.min(x1, x2) - 2, Math.min(y1, y2) - 2, Math.abs(x2 - x1) + 4, Math.abs(y2 - y1) + 4);
            hits++;
          });
          return;
        }
        // PDF hasil scan: baca dulu pakai OCR, lalu tutup kata yang cocok
        usedOcr = true;
        setStatus('Halaman ini hasil scan, membaca tulisannya dulu (OCR)... bisa 10–20 detik');
        if (!worker) worker = await Tesseract.createWorker('ind+eng');
        const { data } = await worker.recognize(canvas, {}, { blocks: true });
        const ocrWords = (data.words && data.words.length) ? data.words : (data.blocks || []).flatMap(b => b.paragraphs.flatMap(p => p.lines.flatMap(l => l.words)));
        ocrWords.forEach(w => {
          const t = norm(w.text);
          if (!t || !targets.some(k => t.includes(k) || (k.length >= 4 && k.includes(t) && t.length >= 3))) return;
          const b = w.bbox;
          ctx.fillRect(b.x0 - 4, b.y0 - 4, b.x1 - b.x0 + 8, b.y1 - b.y0 + 8);
          hits++;
        });
      });
      if (!hits) throw new Error(usedOcr
        ? 'Kata itu tidak terbaca di hasil scan. Coba tulis persis seperti di dokumen, atau pakai kata yang lebih pendek (misalnya nama depan saja).'
        : 'Kata itu tidak ditemukan di PDF.');
      addResult(pdfBlob(bytes), `${baseName(files[0].name)}-disamarkan.pdf`);
      setStatus(`${hits} bagian ditutup${usedOcr ? ' (lewat OCR). Cek hasilnya, karena OCR bisa melewatkan tulisan yang buram.' : '.'}`);
    } finally {
      if (worker) await worker.terminate();
    }
  },

  'bandingkan-pdf': async () => {
    if (files.length !== 2) throw new Error('Pilih tepat 2 file PDF: file lama lalu file baru.');
    const [a, b] = await Promise.all(files.map(async f => (await extractLines(await loadPdfJs(f))).flat().map(l => l.text)));
    const setA = new Set(a), setB = new Set(b);
    const removed = a.filter(l => !setB.has(l)), added = b.filter(l => !setA.has(l));
    const li = (arr, cls, sign) => arr.length ? arr.map(l => `<li class="${cls}">${sign} ${esc(l)}</li>`).join('') : '<li class="muted">Tidak ada</li>';
    results.innerHTML = `<div class="card">
      <h3>Hasil perbandingan</h3>
      <p class="small muted">${removed.length} baris dihapus · ${added.length} baris ditambahkan · ${a.length - removed.length} baris sama</p>
      <h4 class="diff-title">Ada di ${esc(files[0].name)}, hilang di versi baru</h4><ul class="diff">${li(removed, 'del', '−')}</ul>
      <h4 class="diff-title">Baru di ${esc(files[1].name)}</h4><ul class="diff">${li(added, 'add', '+')}</ul>
    </div>`;
  },

  'ubah-gambar': async () => {
    const type = $('optFormat').value;
    const ext = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' }[type];
    for (const f of files) addResult(await imageToBlob(f, type, 0.92), `${baseName(f.name)}.${ext}`);
  },

  'kompres-gambar': async () => {
    const quality = parseInt(q.value, 10) / 100;
    for (const f of files) {
      const type = f.type === 'image/png' ? 'image/webp' : 'image/jpeg';
      addResult(await imageToBlob(f, type, quality), `${baseName(f.name)}-kecil.${type === 'image/webp' ? 'webp' : 'jpg'}`);
    }
  },
};

// Alat Office: kirim file ke server (LibreOffice)
async function officeJob() {
  const fd = new FormData();
  fd.append('file', files[0]);
  setStatus('Mengunggah dan mengonversi... (bisa 10–30 detik)');
  const res = await fetch(`/api/office/${tool}`, {
    method: 'POST', body: fd,
    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
  });
  if (!res.ok) {
    let msg = 'Konversi gagal.';
    try { const j = await res.json(); msg = j.error || j.message || msg; if (j.detail) console.warn('Detail Office:', j.detail); } catch (e) { if (res.status === 413) msg = 'File terlalu besar untuk server.'; }
    throw new Error(msg);
  }
  const cd = res.headers.get('Content-Disposition') || '';
  const name = (cd.match(/filename="?([^";]+)"?/) || [])[1] || 'hasil';
  addResult(await res.blob(), name);
}

runBtn.addEventListener('click', async () => {
  errEl.textContent = ''; setStatus('');
  if (tool !== 'bandingkan-pdf') results.innerHTML = '';
  runBtn.disabled = true; runBtn.textContent = 'Lagi diproses...';
  try { if (engine === 'office') await officeJob(); else if (jobs[tool]) await jobs[tool](); else await window.OfficeJobs[tool](files, addResult, { loadPdfJs }); if (!statusEl.textContent.includes('%') && !statusEl.textContent.includes('ditutup')) setStatus(''); }
  catch (e) {
    console.error(e);
    let msg = e.message || 'Gagal memproses file.';
    if (engine === 'js' && /encrypt|password/i.test(msg)) msg = 'PDF ini terkunci password, tidak bisa diproses.';
    if (/WinAnsi/i.test(msg)) msg = 'Teks berisi karakter yang tidak didukung (misalnya emoji). Pakai huruf biasa saja.';
    errEl.textContent = msg; setStatus('');
  }
  finally { runBtn.disabled = files.length === 0; runBtn.textContent = 'Proses sekarang'; }
});
