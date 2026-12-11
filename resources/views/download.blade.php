@extends('layouts.app')
@section('title', 'Download from a link')
@section('content')
<div class="tool-head">
    <span class="group-emoji lg">⬇️</span>
    <div><h1 class="page-title">Download from a link</h1><p class="muted">Videos, music, or direct files. Choose MP4, MP3, or the original format.</p></div>
</div>

<form class="paste-box" id="linkForm">
    <input id="linkInput" type="url" value="{{ $url }}" placeholder="https://..." required>
    <button class="btn btn-primary" id="checkBtn">Check link</button>
</form>
<p class="error" id="linkError"></p>

<div class="card result-card" id="resultCard" hidden>
    <img id="thumb" alt="" hidden>
    <div class="result-info">
        <span class="tag tag-green" id="source"></span>
        <h3 id="title"></h3>
        <p class="muted small" id="meta"></p>
        <div class="btn-row">
            <a class="btn btn-primary" data-format="mp4">MP4 (video)</a>
            <a class="btn btn-pink" data-format="mp3">MP3 (audio)</a>
            <a class="btn btn-ghost" data-format="original">Original format</a>
        </div>
        <p class="muted small" id="dlNote" hidden>Downloading... long videos can take 1–2 minutes, please keep this page open ⏳</p>
    </div>
</div>

<div class="card note">
    <strong>Note:</strong> Only download content you own or are allowed to download. If a site is blocking requests, try again later or use another link.
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/download.js') }}?v={{ @filemtime(public_path('js/download.js')) }}"></script>
@endpush
