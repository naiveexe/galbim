/* Galbim Downloader — konversi dokumen Office langsung di browser (tanpa server).
   Word: docx-preview · Excel: SheetJS · PowerPoint: pptx-preview · gambar halaman: html2canvas · PDF: pdf-lib · Word: docx */
(function () {
  const A4 = { w: 794, h: 1123 }; // ukuran A4 dalam pixel CSS (96 dpi)
  const pt = px => px * 0.75;     // pixel CSS -> point PDF
  const wait = ms => new Promise(r => setTimeout(r, ms));
  const status = t => { const el = document.getElementById('status'); if (el) el.textContent = t || ''; };
  const base = n => n.replace(/\.[^.]+$/, '');

  // Panggung tersembunyi untuk merender dokumen sebelum difoto
  function stage(width) {
    const host = document.createElement('div');
    host.style.cssText = `position:fixed;left:-20000px;top:0;width:${width ? width + 'px' : 'auto'};background:#fff;color:#000;z-index:-1`;
    document.body.appendChild(host);
    return host;
  }

  async function settle(host) {
    try { await document.fonts.ready; } catch (e) {}
    await Promise.all([...host.querySelectorAll('img')].map(img => img.complete ? 0 : new Promise(r => { img.onload = img.onerror = r; })));
    await wait(150);
  }

  async function snap(el, opts = {}) {
    return html2canvas(el, { scale: 2, backgroundColor: '#ffffff', useCORS: true, logging: false, ...opts });
  }

  async function addCanvasPage(pdf, canvas, wPx, hPx) {
    const jpg = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.92));
    const img = await pdf.embedJpg(await jpg.arrayBuffer());
    const page = pdf.addPage([pt(wPx), pt(hPx)]);
    page.drawImage(img, { x: 0, y: 0, width: pt(wPx), height: pt(hPx) });
  }

  // Potong satu kanvas panjang menjadi beberapa halaman
  async function addSlicedCanvas(pdf, canvas, pageW, pageH, scale) {
    const sliceH = Math.floor(pageH * scale);
    for (let y = 0, n = 1; y < canvas.height; y += sliceH, n++) {
      const h = Math.min(sliceH, canvas.height - y);
      const part = document.createElement('canvas');
      part.width = canvas.width; part.height = sliceH;
      const ctx = part.getContext('2d');
      ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, part.width, part.height);
      ctx.drawImage(canvas, 0, y, canvas.width, h, 0, 0, canvas.width, h);
      await addCanvasPage(pdf, part, pageW, pageH);
    }
  }


  // ===== iLoveAPI (mesin yang sama dengan ilovepdf.com) =====
  const ILOVE = 'https://api.ilovepdf.com/v1';
  const iloveKey = () => (document.querySelector('meta[name="iloveapi-key"]') || {}).content || '';

  async function iloveConvert(file, tool) {
    const key = iloveKey();
    if (!key) throw new Error('nokey');
    const j = async (res, what) => {
      if (!res.ok) { let m = ''; try { m = JSON.stringify(await res.json()); } catch (e) {} throw new Error(what + ' ' + res.status + ' ' + m); }
      return res.json();
    };
    status('Menghubungkan ke mesin konversi...');
    const { token } = await j(await fetch(ILOVE + '/auth', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ public_key: key }) }), 'auth');
    const auth = { Authorization: 'Bearer ' + token };
    const { server, task } = await j(await fetch(ILOVE + '/start/' + tool + '/sg', { headers: auth }), 'start');
    status('Mengunggah file...');
    const fd = new FormData(); fd.append('task', task); fd.append('file', file, file.name);
    const { server_filename } = await j(await fetch(`https://${server}/v1/upload`, { method: 'POST', headers: auth, body: fd }), 'upload');
    status('Mengonversi (kualitas penuh)...');
    await j(await fetch(`https://${server}/v1/process`, { method: 'POST', headers: { ...auth, 'Content-Type': 'application/json' }, body: JSON.stringify({ task, tool, files: [{ server_filename, filename: file.name }] }) }), 'process');
    status('Mengambil hasil...');
    const dl = await fetch(`https://${server}/v1/download/${task}`, { headers: auth });
    if (!dl.ok) throw new Error('download ' + dl.status);
    return dl.blob();
  }

  // Coba iLoveAPI dulu (hasil sempurna). Kalau tidak bisa, pakai mesin browser.
  function withIlove(tool, browserJob, okExt) {
    return async (files, addResult, helpers) => {
      const f = files[0];
      try {
        const blob = await iloveConvert(f, tool);
        status('');
        addResult(blob, base(f.name) + '.pdf');
        return;
      } catch (e) {
        if (e.message !== 'nokey') console.warn('iLoveAPI gagal, pakai mesin browser:', e.message);
        if (okExt && !okExt.test(f.name)) {
          throw new Error(e.message === 'nokey'
            ? 'Format lama ini belum didukung. Buka file-nya di Word/PowerPoint, simpan ulang sebagai .docx atau .pptx, lalu coba lagi.'
            : 'Mesin konversi utama sedang tidak tersedia, dan format ini hanya bisa diproses di sana. Simpan ulang sebagai .docx / .pptx lalu coba lagi.');
        }
        if (e.message !== 'nokey') status('Memakai mesin browser...');
      }
      return browserJob(files, addResult, helpers);
    };
  }

  window.OfficeJobs = {
    // ---------- Word ke PDF ----------
    'word-ke-pdf': async (files, addResult) => {
      const f = files[0];
      if (!/\.docx$/i.test(f.name)) throw new Error('Untuk sekarang yang didukung file .docx. File .doc lama: buka di Word lalu Save As .docx dulu.');
      status('Membaca dokumen Word...');
      const host = stage();
      try {
        await docx.renderAsync(await f.arrayBuffer(), host, null, {
          className: 'docx', inWrapper: false, breakPages: true, ignoreLastRenderedPageBreak: false,
          experimental: true, renderHeaders: true, renderFooters: true, renderFootnotes: true, useBase64URL: true,
        });
        await settle(host);
        const pages = [...host.querySelectorAll('section.docx')];
        if (!pages.length) throw new Error('Dokumen kosong atau tidak bisa dibaca.');
        const pdf = await PDFLib.PDFDocument.create();
        for (let i = 0; i < pages.length; i++) {
          status(`Membuat halaman ${i + 1} dari ${pages.length}...`);
          const el = pages[i];
          el.style.margin = '0'; el.style.boxShadow = 'none';
          const w = el.offsetWidth, h = el.offsetHeight;
          await addCanvasPage(pdf, await snap(el, { width: w, height: h }), w, h);
        }
        addResult(new Blob([await pdf.save()], { type: 'application/pdf' }), base(f.name) + '.pdf');
      } finally { host.remove(); status(''); }
    },

    // ---------- Excel ke PDF ----------
    'excel-ke-pdf': async (files, addResult) => {
      const f = files[0];
      status('Membaca file Excel...');
      const wb = XLSX.read(await f.arrayBuffer(), { type: 'array', cellStyles: true, cellDates: true });
      const pdf = await PDFLib.PDFDocument.create();
      let count = 0;
      for (const name of wb.SheetNames) {
        const ws = wb.Sheets[name];
        if (!ws['!ref']) continue;
        status(`Mengubah sheet "${name}"...`);
        const host = stage();
        host.innerHTML = `<div class="xl-sheet"><div class="xl-title">${name.replace(/</g, '&lt;')}</div>${XLSX.utils.sheet_to_html(ws, { header: '', footer: '' })}</div>`;
        const style = document.createElement('style');
        style.textContent = `.xl-sheet{padding:28px;font:12px Calibri,Arial,sans-serif;color:#000;display:inline-block}
          .xl-title{font-weight:bold;font-size:14px;margin-bottom:10px}
          .xl-sheet table{border-collapse:collapse}
          .xl-sheet td{border:1px solid #bfbfbf;padding:3px 8px;white-space:nowrap;vertical-align:bottom}
          .xl-sheet td[t="n"],.xl-sheet td[data-t="n"]{text-align:right}`;
        host.prepend(style);
        await settle(host);
        const sheet = host.querySelector('.xl-sheet');
        const w = sheet.offsetWidth;
        const landscape = w > A4.w;
        const pageW = landscape ? Math.max(A4.h, w) : A4.w;
        const pageH = Math.round(pageW * (landscape ? A4.w / A4.h : A4.h / A4.w));
        sheet.style.width = pageW + 'px';
        const canvas = await snap(sheet);
        await addSlicedCanvas(pdf, canvas, pageW, pageH, canvas.width / pageW);
        host.remove();
        count++;
      }
      status('');
      if (!count) throw new Error('Semua sheet di file ini kosong.');
      addResult(new Blob([await pdf.save()], { type: 'application/pdf' }), base(f.name) + '.pdf');
    },

    // ---------- PowerPoint ke PDF ----------
    'ppt-ke-pdf': async (files, addResult) => {
      const f = files[0];
      if (!/\.pptx$/i.test(f.name)) throw new Error('Untuk sekarang yang didukung file .pptx. File .ppt lama: buka di PowerPoint lalu Save As .pptx dulu.');
      status('Memuat pembaca PowerPoint...');
      const { init } = (window.pptxPreview || await import(window.PPTX_PREVIEW_URL || 'https://esm.sh/pptx-preview@1.0.7'));
      const W = 1280, H = 720;
      const host = stage(W);
      try {
        status('Membaca slide...');
        const viewer = init(host, { width: W, height: H, mode: 'list' });
        await viewer.preview(await f.arrayBuffer());
        await settle(host);
        await wait(400);
        // setiap slide punya pembungkus .pptx-preview-slide-wrapper
        const wrap = host.querySelector('.pptx-preview-wrapper');
        if (wrap) { wrap.style.height = 'auto'; wrap.style.overflow = 'visible'; wrap.style.background = '#fff'; }
        const slides = [...host.querySelectorAll('.pptx-preview-slide-wrapper')];
        if (!slides.length) throw new Error('Slide tidak bisa dibaca dari file ini.');
        await wait(200);
        const pdf = await PDFLib.PDFDocument.create();
        for (let i = 0; i < slides.length; i++) {
          status(`Membuat slide ${i + 1} dari ${slides.length}...`);
          const el = slides[i]; el.style.margin = '0';
          const w = el.offsetWidth, h = Math.round(el.offsetHeight);
          await addCanvasPage(pdf, await snap(el, { width: w, height: h }), w, h);
        }
        addResult(new Blob([await pdf.save()], { type: 'application/pdf' }), base(f.name) + '.pdf');
      } finally { host.remove(); status(''); }
    },

    // ---------- HTML ke PDF ----------
    'html-ke-pdf': async (files, addResult) => {
      const f = files[0];
      status('Menampilkan halaman HTML...');
      const frame = document.createElement('iframe');
      frame.setAttribute('sandbox', 'allow-same-origin');
      frame.style.cssText = `position:fixed;left:-20000px;top:0;width:${A4.w}px;height:${A4.h}px;border:0;background:#fff`;
      frame.srcdoc = await f.text();
      document.body.appendChild(frame);
      try {
        await new Promise(r => { frame.onload = r; setTimeout(r, 4000); });
        const doc = frame.contentDocument;
        await wait(300);
        const body = doc.body;
        const fullH = Math.max(body.scrollHeight, doc.documentElement.scrollHeight);
        frame.style.height = fullH + 'px';
        await wait(100);
        const canvas = await html2canvas(doc.documentElement, { scale: 2, backgroundColor: '#ffffff', useCORS: true, logging: false, width: A4.w, height: fullH, windowWidth: A4.w, windowHeight: fullH });
        const pdf = await PDFLib.PDFDocument.create();
        await addSlicedCanvas(pdf, canvas, A4.w, A4.h, canvas.width / A4.w);
        addResult(new Blob([await pdf.save()], { type: 'application/pdf' }), base(f.name) + '.pdf');
      } finally { frame.remove(); status(''); }
    },

    // ---------- PDF ke Word ----------
    'pdf-ke-word': async (files, addResult, helpers) => {
      const f = files[0];
      status('Membaca isi PDF...');
      const pdfjs = await helpers.loadPdfJs(f);
      const D = window.docx;
      const sections = [];
      let anyText = false;
      for (let p = 1; p <= pdfjs.numPages; p++) {
        status(`Membaca halaman ${p} dari ${pdfjs.numPages}...`);
        const page = await pdfjs.getPage(p);
        const vp = page.getViewport({ scale: 1 });
        const tc = await page.getTextContent();
        // kelompokkan potongan teks per baris
        const rows = [];
        tc.items.forEach(it => {
          if (!it.str.trim()) return;
          const y = it.transform[5];
          let row = rows.find(r => Math.abs(r.y - y) <= Math.max(2, (it.height || 10) * 0.3));
          if (!row) { row = { y, items: [] }; rows.push(row); }
          row.items.push(it);
        });
        rows.sort((a, b) => b.y - a.y);
        const sizes = rows.flatMap(r => r.items.map(i => i.height || 0)).filter(Boolean).sort((a, b) => a - b);
        const body = sizes[Math.floor(sizes.length / 2)] || 11;
        const paras = [];
        let prevY = null;
        rows.forEach(r => {
          r.items.sort((a, b) => a.transform[4] - b.transform[4]);
          const size = Math.max(...r.items.map(i => i.height || body));
          const bold = r.items.some(i => /bold|black|heavy/i.test((tc.styles[i.fontName] || {}).fontFamily + ' ' + i.fontName));
          const left = r.items[0].transform[4];
          // baris yang jaraknya jauh dianggap paragraf baru (diberi spasi)
          const gap = prevY === null ? 0 : (prevY - r.y) - size * 1.25;
          prevY = r.y;
          const text = r.items.map((it, k) => {
            if (!k) return it.str;
            const prev = r.items[k - 1];
            const space = it.transform[4] - (prev.transform[4] + prev.width) > (it.height || body) * 0.15 ? ' ' : '';
            return space + it.str;
          }).join('').replace(/\s+/g, ' ').trim();
          if (!text) return;
          anyText = true;
          const center = Math.abs((left + r.items.reduce((s, i) => Math.max(s, i.transform[4] + i.width), 0)) / 2 - vp.width / 2) < vp.width * 0.06 && left > vp.width * 0.15;
          paras.push(new D.Paragraph({
            alignment: center ? D.AlignmentType.CENTER : D.AlignmentType.LEFT,
            indent: { left: Math.max(0, Math.round((left - 72) * 20)) },
            spacing: { before: gap > 4 ? Math.round(gap * 20) : 0, after: 0 },
            children: [new D.TextRun({ text, size: Math.round(Math.min(72, size) * 2), bold: bold || size > body * 1.3, font: 'Calibri' })],
          }));
        });
        sections.push({
          properties: { page: { size: { width: Math.round(vp.width * 20), height: Math.round(vp.height * 20) }, margin: { top: 1080, bottom: 1080, left: 1440, right: 1440 } } },
          children: paras.length ? paras : [new D.Paragraph('')],
        });
      }
      if (!anyText) throw new Error('PDF ini tidak berisi teks (kemungkinan hasil scan). Pakai OCR PDF dulu.');
      status('Menyusun file Word...');
      const blob = await D.Packer.toBlob(new D.Document({ creator: 'Galbim Downloader', sections }));
      status('');
      addResult(blob, base(f.name) + '.docx');
    },
  };
  const J = window.OfficeJobs;
  J['word-ke-pdf'] = withIlove('officepdf', J['word-ke-pdf'], /\.docx$/i);
  J['excel-ke-pdf'] = withIlove('officepdf', J['excel-ke-pdf'], /\.(xlsx|xls|ods|csv)$/i);
  J['ppt-ke-pdf'] = withIlove('officepdf', J['ppt-ke-pdf'], /\.pptx$/i);
})();
