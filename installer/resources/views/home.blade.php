@extends('layouts.app')
@section('title', 'Semua alat file dalam satu tempat')
@section('content')
<section class="hero">
    <span class="pill">PDF, gambar, video, musik</span>
    <h1>Download <span class="grad">Links</span></h1>
    <p class="muted">Tempel link video atau musik untuk diunduh jadi MP4/MP3, atau pakai {{ count($tools) }} alat PDF & gambar di bawah. Gratis, file diproses di perangkatmu.</p>
    <form action="{{ route('download') }}" method="GET" class="paste-box">
        <input name="url" type="url" placeholder="Tempel link di sini... (YouTube, TikTok, link file, dll)" required>
        <button class="btn btn-primary">Download</button>
    </form>
</section>

<div class="section-head" id="alat">
    <h2 class="section-title">Semua alat</h2>
    <div class="filters" role="tablist">
        <button class="filter active" data-filter="semua">Semua</button>
        @foreach ($categories as $key => $label)
            <button class="filter" data-filter="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
</div>

<div class="tool-grid">
    @foreach ($tools as $slug => $t)
        <a href="{{ route('tools.show', $slug) }}" class="card tool-card" data-cat="{{ $t['cat'] }}">
            <span class="big">{{ $t['icon'] }}</span>
            <h3>{{ $t['name'] }} @if($t['engine'] === 'office')<span class="tag">server</span>@endif</h3>
            <p>{{ $t['desc'] }}</p>
        </a>
    @endforeach
    <a href="{{ route('download') }}" class="card tool-card" data-cat="semua-only">
        <span class="big">⬇️</span>
        <h3>Download dari link</h3>
        <p>Video jadi MP4 atau MP3, ala SaveFrom.</p>
    </a>
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.filter').forEach(btn => btn.addEventListener('click', () => {
  document.querySelectorAll('.filter').forEach(b => b.classList.toggle('active', b === btn));
  const f = btn.dataset.filter;
  document.querySelectorAll('.tool-card').forEach(c => { c.hidden = f !== 'semua' && c.dataset.cat !== f; });
}));
</script>
@endpush
