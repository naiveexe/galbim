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
const QUALITIES = [['1080', '1080p'], ['720', '720p'], ['480', '480p'], ['360', '360p'], ['best', 'Best']];
const LOGGED_IN = document.querySelector('meta[name="galbim-user"]')?.content === '1';
const LOCKED_Q = LOGGED_IN ? [] : ['1080', 'best'];
let quality = LOGGED_IN ? '1080' : '720';
const picker = document.createElement('div');
picker.className = 'quality';
picker.innerHTML = '<span class="small muted">Video quality:</span>' +
  QUALITIES.map(([v, l]) => `<button type="button" class="q-opt${v === quality ? ' active' : ''}${LOCKED_Q.includes(v) ? ' locked' : ''}" data-q="${v}" ${LOCKED_Q.includes(v) ? 'title="Sign in (free) to unlock this quality"' : ''}>${LOCKED_Q.includes(v) ? '🔒 ' : ''}${l}</button>`).join('') +
  '<span class="small muted q-hint"></span>';
card.querySelector('.btn-row').before(picker);
picker.addEventListener('click', e => {
  const b = e.target.closest('.q-opt');
  if (!b || b.disabled) return;
  if (b.classList.contains('locked')) {
    picker.querySelector('.q-hint').innerHTML = 'This quality is for signed-in users. <a href="/login">Sign in for free</a>';
    return;
  }
  quality = b.dataset.q;
  picker.querySelectorAll('.q-opt').forEach(x => x.classList.toggle('active', x === b));
});

// Tandai resolusi yang tersedia (dibaca di belakang layar, jadi dicek beberapa kali)
async function loadFormats(url) {
  const hint = picker.querySelector('.q-hint');
  picker.querySelectorAll('.q-opt').forEach(b => { b.disabled = false; b.title = ''; });
  const q360 = picker.querySelector('.q-opt[data-q="360"]'); if (q360) q360.textContent = '360p';
  hint.textContent = 'checking resolutions...';
  for (let i = 0; i < 12 && url === currentUrl; i++) {
    try {
      const r = await (await post('/api/formats', { url })).json();
      if (r.ready) {
        const max = r.heights[0] || 0;
        if (!max) { hint.textContent = ''; return; }
        picker.querySelectorAll('.q-opt').forEach(b => {
          const v = b.dataset.q;
          if (v !== 'best' && +v > max) { b.disabled = true; b.title = 'Not available for this video'; }
        });
        const label = max >= 2160 ? '4K' : max >= 1440 ? '2K' : max + 'p';
        const usable = [...picker.querySelectorAll('.q-opt')].filter(b => !b.disabled && !b.classList.contains('locked') && b.dataset.q !== 'best');
        if (!usable.length) {
          // Video lebih kecil dari 360p: aktifkan pilihan terkecil, hasilnya otomatis resolusi asli video
          const low = picker.querySelector('.q-opt[data-q="360"]');
          low.disabled = false; low.title = '';
          low.textContent = label;
          low.click();
        } else if (picker.querySelector('.q-opt.active').disabled) {
          usable[0].click();
        }
        hint.textContent = `up to ${label}`;
        refreshSummary();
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
  if (!/^https?:\/\//i.test(url)) { err.textContent = 'Enter a link that starts with http:// or https://'; return; }
  btn.disabled = true; btn.textContent = 'Ngecek...';
  try {
    const res = await post('/api/info', { url });
    const data = await res.json();
    if (!res.ok) { err.textContent = (data.detail && console.warn('Galbim detail:', data.detail), data.error || data.message || 'This link couldn’t be processed.'); return; }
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
    err.textContent = 'The server isn’t responding. Please try again.';
  } finally {
    btn.disabled = false; btn.textContent = 'Check link';
  }
}

async function startDownload(format) {
  if (busy) return;
  busy = true;
  err.textContent = '';
  card.querySelectorAll('[data-format]').forEach(a => a.classList.add('disabled'));
  dlBtn.disabled = true; dlBtn.textContent = 'Processing...';
  setProg(3, 'Preparing...');
  try {
    const res = await post('/api/start', { url: currentUrl, format, quality });
    const data = await res.json();
    if (!res.ok) throw Object.assign(new Error(data.error || data.message || 'Couldn’t start the download.'), { detail: data.detail });

    // Tanya progres tiap 1 detik sampai selesai
    while (true) {
      await new Promise(r => setTimeout(r, 1000));
      const s = await (await fetch(`/api/status/${data.id}`, { headers: { Accept: 'application/json' } })).json();
      if (s.status === 'error') throw Object.assign(new Error(s.error || 'Download failed.'), { detail: s.detail });
      if (s.status === 'done') {
        setProg(100, 'Done! Sending the file to your browser...');
        window.location = `/api/file/${data.id}`;
        break;
      }
      setProg(s.progress || 3, `${s.stage || 'Processing'}${s.progress && s.progress < 100 ? ' ' + Math.round(s.progress) + '%' : '...'}`);
    }
  } catch (e) {
    prog.hidden = true;
    err.textContent = (e.detail && console.warn('Galbim detail:', e.detail), e.message);
  } finally {
    busy = false;
    card.querySelectorAll('[data-format]').forEach(a => a.classList.remove('disabled'));
    dlBtn.disabled = false; dlBtn.textContent = 'Download';
  }
}

form.addEventListener('submit', e => { e.preventDefault(); check(); });

// Pilih format dulu, lalu konfirmasi lewat satu tombol Download
let format = 'mp4';
const FORMAT_LABEL = { mp4: 'MP4 (video)', mp3: 'MP3 (audio)', original: 'Original format' };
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
  confirmBox.querySelector('.confirm-text').innerHTML = 'You’ll get: <strong>' + parts.join(' · ') + '</strong>';
}

card.querySelectorAll('[data-format]').forEach(a => {
  a.classList.remove('btn-pink');
  a.addEventListener('click', e => { e.preventDefault(); format = a.dataset.format; refreshSummary(); });
});
picker.addEventListener('click', () => setTimeout(refreshSummary));
dlBtn.addEventListener('click', () => startDownload(format));
refreshSummary();
if (input.value) check();
