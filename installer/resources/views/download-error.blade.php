@extends('layouts.app')
@section('title', 'Gagal mengunduh')
@section('content')
<a href="javascript:history.back()" class="back">← Kembali</a>
<div class="tool-head">
    <span class="group-emoji">⚠️</span>
    <div><h1 class="page-title">Gagal mengunduh</h1><p class="muted">{{ $message }}</p></div>
</div>
@if ($detail)
    <div class="card note"><strong>Detail teknis:</strong><pre class="detail">{{ $detail }}</pre></div>
@endif
@endsection
