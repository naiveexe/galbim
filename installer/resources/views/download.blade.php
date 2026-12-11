@extends('layouts.app')
@section('title', 'Download dari link')
@section('content')
<div class="tool-head">
    <span class="group-emoji lg">⬇️</span>
    <div><h1 class="page-title">Download dari link</h1><p class="muted">Video, musik, atau file langsung. Pilih MP4, MP3, atau format asli.</p></div>
</div>

<form class="paste-box" id="linkForm">
    <input id="linkInput" type="url" value="{{ $url }}" placeholder="https://..." required>
    <button class="btn btn-primary" id="checkBtn">Cek link</button>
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
            <a class="btn btn-ghost" data-format="original">Format asli</a>
        </div>
        <p class="muted small" id="dlNote" hidden>Lagi diunduh... video panjang bisa makan waktu 1–2 menit, jangan tutup halaman ini ⏳</p>
    </div>
</div>

<div class="card note">
    <strong>Catatan:</strong> unduh hanya konten milikmu sendiri atau yang memang boleh diunduh. Kalau suatu situs sedang memblokir, coba lagi nanti atau pakai link lain.
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/download.js') }}?v={{ @filemtime(public_path('js/download.js')) }}"></script>
@endpush
