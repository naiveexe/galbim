@extends('layouts.app')
@section('title', 'Every file tool in one place')
@section('content')
<section class="hero">
    <span class="pill">PDF, images, video, music</span>
    <h1>Download <span class="grad">Links</span></h1>
    <p class="muted">Paste a video or music link to download it as MP4/MP3, or use the {{ count($tools) }} PDF & image tools below. Free, and your files are processed on your device.</p>
    <form action="{{ route('download') }}" method="GET" class="paste-box">
        <input name="url" type="url" placeholder="Paste a link here... (YouTube, TikTok, Instagram, X, file links, etc.)" required>
        <button class="btn btn-primary">Download</button>
    </form>
</section>

<div class="section-head" id="tools">
    <h2 class="section-title">All tools</h2>
    <div class="filters" role="tablist">
        <button class="filter active" data-filter="semua">All</button>
        @foreach ($categories as $key => $label)
            <button class="filter" data-filter="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
</div>

<div class="tool-grid">
    @foreach ($tools as $slug => $t)
        <a href="{{ route('tools.show', \App\Http\Controllers\ToolController::publicSlug($slug)) }}" class="card tool-card" data-cat="{{ $t['cat'] }}">
            <span class="big">{{ $t['icon'] }}</span>
            <h3>{{ $t['name'] }} @if(! empty($t['login']))<span class="lock" title="Sign-in required (free)">🔒 Login</span>@endif</h3>
            <p>{{ $t['desc'] }}</p>
        </a>
    @endforeach
    <a href="{{ route('download') }}" class="card tool-card" data-cat="semua-only">
        <span class="big">⬇️</span>
        <h3>Download from a link</h3>
        <p>Turn videos into MP4 or MP3, SaveFrom-style.</p>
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
