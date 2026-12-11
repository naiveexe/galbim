@extends('layouts.app')
@section('title', $tool['name'])
@section('content')
<a href="{{ route('home') }}#tools" class="back">← All tools</a>
<div class="tool-head">
    <span class="group-emoji">{{ $tool['icon'] }}</span>
    <div><h1 class="page-title">{{ $tool['name'] }}</h1><p class="muted">{{ $tool['desc'] }}</p></div>
</div>
<div class="card locked-card">
    <span style="font-size:32px">🔒</span>
    <h2>Sign in to use this tool</h2>
    <p class="muted">It’s free. Sign up with email or Google and every PDF tool plus 1080p video quality unlocks instantly.</p>
    <div class="btn-row">
        <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-ghost">Sign up free</a>
    </div>
</div>
@endsection
