@extends('layouts.app')
@section('title', 'Sign up')
@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="page-title">Create your free account</h1>
        <p class="muted small">One account unlocks every Galbim feature.</p>
        @include('auth._status')
        @include('auth._google')
        <form method="POST" action="{{ route('register') }}" class="auth-form">
            @csrf
            <label>Name<input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm password<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <button class="btn btn-primary btn-block">Create account</button>
        </form>
        <p class="small muted center">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</div>
@endsection
