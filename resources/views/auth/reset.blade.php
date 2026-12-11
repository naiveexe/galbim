@extends('layouts.app')
@section('title', 'Reset your password')
@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="page-title">Reset your password</h1>
        @include('auth._status')
        <form method="POST" action="{{ route('password.update') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"></label>
            <label>New password<input type="password" name="password" required minlength="8" autofocus autocomplete="new-password"></label>
            <label>Confirm new password<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <button class="btn btn-primary btn-block">Save password</button>
        </form>
    </div>
</div>
@endsection
