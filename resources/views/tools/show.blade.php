@extends('layouts.app')
@section('title', $tool['name'])
@section('content')
<a href="{{ route('home') }}#tools" class="back">← All tools</a>
<div class="tool-head">
    <span class="group-emoji">{{ $tool['icon'] }}</span>
    <div><h1 class="page-title">{{ $tool['name'] }}</h1><p class="muted">{{ $tool['desc'] }}</p></div>
</div>

<div id="tool" data-tool="{{ $slug }}" data-engine="{{ $tool['engine'] }}">
    <label class="dropzone card" id="dropzone">
        <input type="file" id="fileInput" accept="{{ $tool['accept'] }}" @if($tool['multiple']) multiple @endif hidden>
        <span class="big">📂</span>
        <strong>Click or drag files here</strong>
        <span class="muted small">{{ $tool['multiple'] ? 'You can select multiple files' : 'One file only' }} · {{ $tool['accept'] }}</span>
    </label>

    <ul class="file-list" id="fileList"></ul>

    <div id="workspace"></div>

    <div class="card options">
        @switch($slug)
            @case('pisah-pdf')
                <label>Pages to extract<input id="optPages" placeholder="e.g. 1-3, 5, 8"></label>
                @break
            @case('putar-pdf')
                <label>Rotate
                    <select id="optRotate"><option value="90">90° clockwise</option><option value="180">180°</option><option value="270">90° counterclockwise</option></select>
                </label>
                @break
            @case('potong-pdf')
                <p class="small muted">Drag the orange box on the page preview: pull the corners or edges to resize, drag the middle to move it.</p>
                <label class="check"><input type="checkbox" id="cropAll" checked> Apply to all pages (uncheck to crop only the page shown)</label>
                @break
            @case('kompres-pdf')
                <label>Compression level
                    <select id="optLevel"><option value="kuat">Strong (smallest file)</option><option value="sedang" selected>Medium (recommended)</option><option value="ringan">Light (high quality)</option></select>
                </label>
                <p class="small muted">Pages are turned into images, so text can no longer be copied.</p>
                @break
            @case('ocr-pdf')
                <p class="small muted">Languages: English + Indonesian. Takes a while (about 5–15 seconds per page).</p>
                @break
            @case('jpg-ke-pdf')
            @case('gabung-pdf')
                <p class="small muted">Files are processed in list order. Use ↑ ↓ to reorder.</p>
                @break
            @case('atur-pdf')
                <p class="small muted">Use the buttons under each page: ← → to move, ⟳ to rotate, ✕ to delete.</p>
                @break
            @case('edit-pdf')
                <label>Text to add<input id="optText" placeholder="Type text..." value="Sample text"></label>
                <div class="grid-4">
                    <label>Size<input type="number" id="optSize" value="16" min="6" max="120"></label>
                    <label>Color<input type="color" id="optColor" value="#111111"></label>
                </div>
                <p class="small muted">Click the page preview to place text. You can place it multiple times.</p>
                @break
            @case('tanda-tangan')
                <span class="small">Draw your signature in this box:</span>
                <canvas id="sigPad" class="sig-pad" width="500" height="160"></canvas>
                <div class="btn-row">
                    <button type="button" class="btn btn-ghost btn-sm" id="sigClear">Clear signature</button>
                </div>
                <label>Signature width: <span id="sigWidthLabel">25%</span><input type="range" id="sigWidth" min="10" max="60" value="25"></label>
                <p class="small muted">Then click the page preview to place your signature.</p>
                @break
            @case('tanda-air')
                <label>Watermark text<input id="optText" value="CONFIDENTIAL"></label>
                <div class="grid-4">
                    <label>Size<input type="number" id="optSize" value="60" min="10" max="200"></label>
                    <label>Opacity (%)<input type="number" id="optOpacity" value="20" min="5" max="100"></label>
                </div>
                @break
            @case('nomor-halaman')
                <div class="grid-4">
                    <label>Position
                        <select id="optPos"><option value="bc">Bottom center</option><option value="br">Bottom right</option><option value="tr">Top right</option></select>
                    </label>
                    <label>Format
                        <select id="optFormat"><option value="n">1</option><option value="hal">Page 1 of N</option></select>
                    </label>
                    <label>Start at<input type="number" id="optStart" value="1" min="0"></label>
                </div>
                @break
            @case('samarkan-pdf')
                <label>Words to redact (separate with commas)<input id="optWords" placeholder="e.g. Sulthan, thank you, 555-0123"></label>
                <p class="small muted">Only exact words or phrases are matched (not case-sensitive): "sulthan" won’t touch "sulthanah". Matches show as black boxes on the preview — click a box to keep that spot visible. Pages are flattened into images so the text is truly gone. Scanned PDFs work too (OCR, slower).</p>
                @break
            @case('bandingkan-pdf')
                <p class="small muted">Select exactly 2 files: the old file first, then the new one.</p>
                @break
            @case('ubah-gambar')
                <label>Convert to
                    <select id="optFormat"><option value="image/jpeg">JPG / JPEG</option><option value="image/png">PNG</option><option value="image/webp">WEBP</option></select>
                </label>
                @break
            @case('kompres-gambar')
                <label>Quality: <span id="qualityLabel">70%</span><input type="range" id="optQuality" min="10" max="95" value="70"></label>
                @break
            @case('word-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Converted with the iLovePDF engine, matching Word exactly. Files are sent to iLovePDF servers and deleted automatically.</p>
                @else
                    <p class="small muted">Processed in your browser. Text, tables, images, headers, and footers are kept. Very complex layouts may shift slightly. For older .doc files, save as .docx first.</p>
                @endif
                @break
            @case('excel-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Converted with the iLovePDF engine, including charts and cell colors. Files are sent to iLovePDF servers and deleted automatically.</p>
                @else
                    <p class="small muted">Processed in your browser. Each sheet becomes a PDF page with a table. Charts and cell colors aren’t included yet.</p>
                @endif
                @break
            @case('ppt-ke-pdf')
                @if (config('sedot.iloveapi_key'))
                    <p class="small muted">Converted with the iLovePDF engine, keeping slide designs intact. Files are sent to iLovePDF servers and deleted automatically.</p>
                @else
                    <p class="small muted">Processed in your browser. Each slide becomes one page. Animations and special effects aren’t included. For older .ppt files, save as .pptx first.</p>
                @endif
                @break
            @case('html-ke-pdf')
                <p class="small muted">Processed in your browser on A4 pages. Images from other websites may be missing if those sites block it.</p>
                @break
            @case('pdf-ke-word')
                <p class="small muted">Processed in your browser. Text, font sizes, bold, and paragraph positions are kept, so it’s ready to edit. Images and tables aren’t included yet.</p>
                @break
            @default
                @if ($tool['engine'] === 'office')
                    <p class="small muted">Processed with Microsoft Office on the server. The first run can take a while (10–30 seconds).</p>
                @else
                    <p class="small muted">Each page becomes one JPG file.</p>
                @endif
        @endswitch
        <button class="btn btn-primary btn-block" id="runBtn" disabled>Process now</button>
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
