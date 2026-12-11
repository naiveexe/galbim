@extends('layouts.app')
@section('title', 'Download failed')
@section('content')
<a href="javascript:history.back()" class="back">← Back</a>
<div class="tool-head">
    <span class="group-emoji">⚠️</span>
    <div><h1 class="page-title">Download failed</h1><p class="muted">{{ $message }}</p></div>
</div>
@if ($detail)
    <div class="card note"><strong>Technical details:</strong><pre class="detail">{{ $detail }}</pre></div>
@endif
@endsection
