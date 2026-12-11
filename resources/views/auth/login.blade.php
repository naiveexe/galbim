@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="page-title">Sign in</h1>
        <p class="muted small">Sign in to unlock every PDF tool and 1080p video quality.</p>
        @include('auth._status')
        @include('auth._google')
        <form method="POST" action="{{ route('login') }}" class="auth-form">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <div class="auth-row">
                <label class="check"><input type="checkbox" name="remember" checked> Remember me</label>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </div>
            <button class="btn btn-primary btn-block">Sign in</button>
        </form>
        <p class="small muted center">Don’t have an account? <a href="{{ route('register') }}">Sign up free</a></p>
    </div>
</div>
@endsection
