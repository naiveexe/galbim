@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="page-title">Forgot password</h1>
        <p class="muted small">Enter your account email. We’ll send you a link to reset your password (valid for 60 minutes).</p>
        @include('auth._status')
        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <button class="btn btn-primary btn-block">Send reset link</button>
        </form>
        <p class="small muted center"><a href="{{ route('login') }}">← Back to sign in</a></p>
    </div>
</div>
@endsection
