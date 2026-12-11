@extends('layouts.app')
@section('title', $tool['name'])
@section('content')
<a href="{{ route('home') }}#alat" class="back">← Semua alat</a>
<div class="tool-head">
    <span class="group-emoji">{{ $tool['icon'] }}</span>
    <div><h1 class="page-title">{{ $tool['name'] }}</h1><p class="muted">{{ $tool['desc'] }}</p></div>
</div>

<div id="tool" data-tool="{{ $slug }}" data-engine="{{ $tool['engine'] }}">
    <label class="dropzone card" id="dropzone">
        <input type="file" id="fileInput" accept="{{ $tool['accept'] }}" @if($tool['multiple']) multiple @endif hidden>
        <span class="big">📂</span>
        <strong>Klik atau seret file ke sini</strong>
        <span class="muted small">{{ $tool['multiple'] ? 'Bisa pilih banyak file sekaligus' : 'Satu file saja' }} · {{ $tool['accept'] }}</span>
    </label>

    <ul class="file-list" id="fileList"></ul>

    <div id="workspace"></div>

    <div class="card options">
        @switch($slug)
            @case('pisah-pdf')
                <label>Halaman yang diambil<input id="optPages" placeholder="Contoh: 1-3, 5, 8"></label>
                @break
            @case('putar-pdf')
                <label>Putar
                    <select id="optRotate"><option value="90">90° searah jarum jam</option><option value="180">180°</option><option value="270">90° berlawanan jarum jam</option></select>
                </label>
                @break
            @case('potong-pdf')
                <p class="small muted">Pangkas margin dalam milimeter.</p>
                <div class="grid-4">
                    <label>Atas<input type="number" id="cropTop" value="10" min="0"></label>
                    <label>Bawah<input type="number" id="cropBottom" value="10" min="0"></label>
                    <label>Kiri<input type="number" id="cropLeft" value="10" min="0"></label>
                    <label>Kanan<input type="number" id="cropRight" value="10" min="0"></label>
                </div>
                @break
            @case('kompres-pdf')
                <label>Tingkat kompresi
                    <select id="optLevel"><option value="kuat">Kuat (file paling kecil)</option><option value="sedang" selected>Sedang (disarankan)</option><option value="ringan">Ringan (kualitas tinggi)</option></select>
                </label>
                <p class="small muted">Halaman diubah jadi gambar, jadi teksnya tidak bisa di-copy lagi.</p>
                @break
            @case('ocr-pdf')
                <p class="small muted">Bahasa: Indonesia + Inggris. Proses agak lama (sekitar 5–15 detik per halaman).</p>
                @break
            @case('jpg-ke-pdf')
            @case('gabung-pdf')
                <p class="small muted">Urutan file = urutan di daftar. Pakai ↑ ↓ untuk mengatur.</p>
                @break
            @case('atur-pdf')
                <p class="small muted">Pakai tombol di bawah setiap halaman: ← → untuk geser, ⟳ untuk putar, ✕ untuk hapus.</p>
                @break
            @case('edit-pdf')
                <label>Teks yang ditambahkan<input id="optText" placeholder="Tulis teks..." value="Contoh teks"></label>
                <div class="grid-4">
                    <label>Ukuran<input type="number" id="optSize" value="16" min="6" max="120"></label>
                    <label>Warna<input type="color" id="optColor" value="#111111"></label>
                </div>
                <p class="small muted">Klik pada pratinjau halaman untuk menaruh teks. Bisa ditaruh berkali-kali.</p>
                @break
            @case('tanda-tangan')
                <span class="small">Gambar tanda tanganmu di kotak ini:</span>
                <canvas id="sigPad" class="sig-pad" width="500" height="160"></canvas>
                <div class="btn-row">
                    <button type="button" class="btn btn-ghost btn-sm" id="sigClear">Hapus coretan</button>
                </div>
                <label>Lebar tanda tangan: <span id="sigWidthLabel">25%</span><input type="range" id="sigWidth" min="10" max="60" value="25"></label>
                <p class="small muted">Lalu klik pada pratinjau halaman untuk menaruh tanda tangan.</p>
                @break
            @case('tanda-air')
                <label>Teks tanda air<input id="optText" value="RAHASIA"></label>
                <div class="grid-4">
                    <label>Ukuran<input type="number" id="optSize" value="60" min="10" max="200"></label>
                    <label>Transparansi (%)<input type="number" id="optOpacity" value="20" min="5" max="100"></label>
                </div>
                @break
            @case('nomor-halaman')
                <div class="grid-4">
                    <label>Posisi
                        <select id="optPos"><option value="bc">Bawah tengah</option><option value="br">Bawah kanan</option><option value="tr">Atas kanan</option></select>
                    </label>
                    <label>Format
                        <select id="optFormat"><option value="n">1</option><option value="hal">Halaman 1 dari N</option></select>
                    </label>
                    <label>Mulai dari<input type="number" id="optStart" value="1" min="0"></label>
                </div>
                @break
            @case('samarkan-pdf')
                <label>Kata yang disamarkan (pisahkan dengan koma)<input id="optWords" placeholder="Contoh: 08123456789, Jl. Melati"></label>
                <p class="small muted">Bagian yang mengandung kata itu ditutup kotak hitam, lalu halaman diubah jadi gambar supaya teksnya benar-benar hilang. PDF hasil scan juga bisa (dibaca pakai OCR, lebih lama).</p>
                @break
            @case('bandingkan-pdf')
                <p class="small muted">Pilih tepat 2 file: file lama dulu, lalu file baru.</p>
                @break
            @case('ubah-gambar')
                <label>Ubah ke format
                    <select id="optFormat"><option value="image/jpeg">JPG / JPEG</option><option value="image/png">PNG</option><option value="image/webp">WEBP</option></select>
                </label>
                @break
            @case('kompres-gambar')
                <label>Kualitas: <span id="qualityLabel">70%</span><input type="range" id="optQuality" min="10" max="95" value="70"></label>
                @break
            @case('word-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Dikonversi memakai mesin iLovePDF, hasilnya sama seperti di Word. File dikirim ke server iLovePDF lalu dihapus otomatis.</p>
                @else
                    <p class="small muted">Diproses di browser. Teks, tabel, gambar, header dan footer ikut. Layout yang sangat rumit bisa sedikit bergeser. Format .doc lama: simpan ulang sebagai .docx dulu.</p>
                @endif
                @break
            @case('excel-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Dikonversi memakai mesin iLovePDF, termasuk grafik dan warna sel. File dikirim ke server iLovePDF lalu dihapus otomatis.</p>
                @else
                    <p class="small muted">Diproses di browser. Setiap sheet jadi halaman PDF berisi tabel. Grafik dan warna sel belum ikut.</p>
                @endif
                @break
            @case('ppt-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Dikonversi memakai mesin iLovePDF, desain slide ikut persis. File dikirim ke server iLovePDF lalu dihapus otomatis.</p>
                @else
                    <p class="small muted">Diproses di browser. Satu slide jadi satu halaman. Animasi dan efek khusus tidak ikut. Format .ppt lama: simpan ulang sebagai .pptx dulu.</p>
                @endif
                @break
            @case('html-ke-pdf')
                <p class="small muted">Diproses di browser, ukuran halaman A4. Gambar dari internet mungkin tidak ikut kalau situsnya melarang.</p>
                @break
            @case('pdf-ke-word')
                <p class="small muted">Diproses di browser. Teks, ukuran huruf, tebal, dan posisi paragraf ikut, jadi bisa langsung diedit. Gambar dan tabel belum ikut.</p>
                @break
            @default
                @if ($tool['engine'] === 'office')
                    <p class="small muted">Diproses memakai Microsoft Office di laptop server. Pertama kali bisa agak lama (10–30 detik).</p>
                @else
                    <p class="small muted">Setiap halaman jadi satu file JPG.</p>
                @endif
        @endswitch
        <button class="btn btn-primary btn-block" id="runBtn" disabled>Proses sekarang</button>
        <p class="small muted" id="status"></p>
        <p class="error" id="toolError"></p>
    </div>

    <div id="results"></div>
</div>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf-lib/1.17.1/pdf-lib.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
@if (in_array($slug, ['ocr-pdf', 'samarkan-pdf']))
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
@endif
@if (in_array($slug, ['word-ke-pdf', 'excel-ke-pdf', 'ppt-ke-pdf', 'html-ke-pdf']))
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
@endif
@if ($slug === 'word-ke-pdf')
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/docx-preview@0.4.1/dist/docx-preview.min.js"></script>
@endif
@if ($slug === 'excel-ke-pdf')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
@endif
@if ($slug === 'ppt-ke-pdf')
<script src="https://cdn.jsdelivr.net/npm/pptx-preview@1.0.7/dist/pptx-preview.umd.js"></script>
@endif
@if ($slug === 'pdf-ke-word')
<script src="https://cdn.jsdelivr.net/npm/docx@9.16.2/dist/index.iife.js"></script>
@endif
<script src="{{ asset('js/office.js') }}?v={{ @filemtime(public_path('js/office.js')) }}"></script>
<script src="{{ asset('js/tools.js') }}?v={{ @filemtime(public_path('js/tools.js')) }}"></script>
@endpush
