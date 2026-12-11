const form = document.getElementById('linkForm');
const input = document.getElementById('linkInput');
const btn = document.getElementById('checkBtn');
const err = document.getElementById('linkError');
const card = document.getElementById('resultCard');
const note = document.getElementById('dlNote');
const token = document.querySelector('meta[name="csrf-token"]').content;
const post = (url, body) => fetch(url, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
  body: JSON.stringify(body),
});

// Progress bar dibuat lewat JS supaya tidak perlu mengubah tampilan
const prog = document.createElement('div');
prog.className = 'dl-progress';
prog.hidden = true;
prog.innerHTML = '<div class="dl-bar"><span></span></div><p class="small muted dl-label"></p>';
note.after(prog);
const setProg = (pct, label) => {
  prog.hidden = false;
  prog.querySelector('span').style.width = Math.max(3, Math.min(100, pct)) + '%';
  prog.querySelector('.dl-label').textContent = label;
};

// Pemilih kualitas video (dibuat lewat JS)
const QUALITIES = [['1080', '1080p'], ['720', '720p'], ['480', '480p'], ['360', '360p'], ['best', 'Terbaik']];
let quality = '1080';
const picker = document.createElement('div');
picker.className = 'quality';
picker.innerHTML = '<span class="small muted">Kualitas video:</span>' +
  QUALITIES.map(([v, l]) => `<button type="button" class="q-opt${v === quality ? ' active' : ''}" data-q="${v}">${l}</button>`).join('') +
  '<span class="small muted q-hint"></span>';
card.querySelector('.btn-row').before(picker);
picker.addEventListener('click', e => {
  const b = e.target.closest('.q-opt');
  if (!b || b.disabled) return;
  quality = b.dataset.q;
  picker.querySelectorAll('.q-opt').forEach(x => x.classList.toggle('active', x === b));
});

// Tandai resolusi yang tersedia (dibaca di belakang layar, jadi dicek beberapa kali)
async function loadFormats(url) {
  const hint = picker.querySelector('.q-hint');
  picker.querySelectorAll('.q-opt').forEach(b => { b.disabled = false; b.title = ''; });
  hint.textContent = 'mengecek resolusi...';
  for (let i = 0; i < 12 && url === currentUrl; i++) {
    try {
      const r = await (await post('/api/formats', { url })).json();
      if (r.ready) {
        const max = r.heights[0] || 0;
        if (!max) { hint.textContent = ''; return; }
        picker.querySelectorAll('.q-opt').forEach(b => {
          const v = b.dataset.q;
          if (v !== 'best' && +v > max) { b.disabled = true; b.title = 'Tidak tersedia untuk video ini'; }
        });
        if (picker.querySelector('.q-opt.active').disabled) {
          const first = [...picker.querySelectorAll('.q-opt')].find(b => !b.disabled);
          first.click();
        }
        hint.textContent = `maks ${max >= 2160 ? '4K' : max >= 1440 ? '2K' : max + 'p'}`;
        return;
      }
    } catch (e) { break; }
    await new Promise(r => setTimeout(r, 1500));
  }
  hint.textContent = '';
}

let currentUrl = '';
let busy = false;

async function check() {
  err.textContent = '';
  card.hidden = true;
  prog.hidden = true;
  const url = input.value.trim();
  if (!/^https?:\/\//i.test(url)) { err.textContent = 'Masukkan link yang diawali http:// atau https://'; return; }
  btn.disabled = true; btn.textContent = 'Ngecek...';
  try {
    const res = await post('/api/info', { url });
    const data = await res.json();
    if (!res.ok) { err.textContent = (data.error || data.message || 'Link tidak bisa diproses.') + (data.detail ? '\nDetail: ' + data.detail : ''); return; }
    currentUrl = url;
    document.getElementById('title').textContent = data.title;
    document.getElementById('source').textContent = data.source;
    document.getElementById('meta').textContent = [data.uploader, data.duration].filter(Boolean).join(' · ');
    const thumb = document.getElementById('thumb');
    if (data.thumbnail) { thumb.src = data.thumbnail; thumb.hidden = false; } else { thumb.hidden = true; }
    card.querySelectorAll('[data-format]').forEach(a => {
      a.removeAttribute('href');
      a.hidden = a.dataset.format !== 'original' && !data.is_media;
    });
    card.hidden = false;
    picker.hidden = !data.is_media;
    format = data.is_media ? 'mp4' : 'original';
    refreshSummary();
    if (data.is_media) loadFormats(url);
  } catch (e) {
    err.textContent = 'Server tidak merespons. Pastikan Laragon jalan.';
  } finally {
    btn.disabled = false; btn.textContent = 'Cek link';
  }
}

async function startDownload(format) {
  if (busy) return;
  busy = true;
  err.textContent = '';
  card.querySelectorAll('[data-format]').forEach(a => a.classList.add('disabled'));
  dlBtn.disabled = true; dlBtn.textContent = 'Memproses...';
  setProg(3, 'Menyiapkan...');
  try {
    const res = await post('/api/start', { url: currentUrl, format, quality });
    const data = await res.json();
    if (!res.ok) throw Object.assign(new Error(data.error || data.message || 'Gagal memulai download.'), { detail: data.detail });

    // Tanya progres tiap 1 detik sampai selesai
    while (true) {
      await new Promise(r => setTimeout(r, 1000));
      const s = await (await fetch(`/api/status/${data.id}`, { headers: { Accept: 'application/json' } })).json();
      if (s.status === 'error') throw Object.assign(new Error(s.error || 'Gagal mengunduh.'), { detail: s.detail });
      if (s.status === 'done') {
        setProg(100, 'Selesai! File sedang dikirim ke browser...');
        window.location = `/api/file/${data.id}`;
        break;
      }
      setProg(s.progress || 3, `${s.stage || 'Memproses'}${s.progress && s.progress < 100 ? ' ' + Math.round(s.progress) + '%' : '...'}`);
    }
  } catch (e) {
    prog.hidden = true;
    err.textContent = e.message + (e.detail ? '\nDetail: ' + e.detail : '');
  } finally {
    busy = false;
    card.querySelectorAll('[data-format]').forEach(a => a.classList.remove('disabled'));
    dlBtn.disabled = false; dlBtn.textContent = 'Download';
  }
}

form.addEventListener('submit', e => { e.preventDefault(); check(); });

// Pilih format dulu, lalu konfirmasi lewat satu tombol Download
let format = 'mp4';
const FORMAT_LABEL = { mp4: 'MP4 (video)', mp3: 'MP3 (audio)', original: 'Format asli' };
const confirmBox = document.createElement('div');
confirmBox.className = 'confirm';
confirmBox.innerHTML = '<p class="small confirm-text"></p><button type="button" class="btn btn-primary" id="dlBtn">Download</button>';
card.querySelector('.btn-row').after(confirmBox);
const dlBtn = confirmBox.querySelector('#dlBtn');

function refreshSummary() {
  card.querySelectorAll('[data-format]').forEach(a => {
    const on = a.dataset.format === format;
    a.classList.toggle('btn-primary', on);
    a.classList.toggle('btn-ghost', !on);
    a.setAttribute('aria-pressed', on);
  });
  picker.classList.toggle('muted-off', format !== 'mp4');
  const q = picker.querySelector('.q-opt.active');
  const parts = [FORMAT_LABEL[format]];
  if (format === 'mp4' && q) parts.push(q.textContent);
  confirmBox.querySelector('.confirm-text').innerHTML = 'Akan diunduh: <strong>' + parts.join(' · ') + '</strong>';
}

card.querySelectorAll('[data-format]').forEach(a => {
  a.classList.remove('btn-pink');
  a.addEventListener('click', e => { e.preventDefault(); format = a.dataset.format; refreshSummary(); });
});
picker.addEventListener('click', () => setTimeout(refreshSummary));
dlBtn.addEventListener('click', () => startDownload(format));
refreshSummary();
if (input.value) check();
