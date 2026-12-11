@extends('layouts.app')
@section('title', $title)
@section('content')
<article class="legal">
    <h1 class="page-title">{{ $title }}</h1>
    <p class="muted small">Last updated: December 8, 2026</p>
    @if ($page === 'privasi')
        <h2>Data we store</h2>
        <p>When you create an account, we store your name, email address, and a hashed password. If you sign in with Google, we receive your name, email address, and profile photo from your Google Account. We never receive your Google password.</p>
        <h2>Files you process</h2>
        <p>PDF and image tools run right in your browser, so those files are never sent to our server. For link downloads, videos are processed temporarily on our server and deleted automatically within 30 minutes.</p>
        <h2>How we use data</h2>
        <p>Account data is only used to sign you in, unlock member features, and send password reset emails when you ask for them. We never sell or share your data, and we don’t use tracking ads.</p>
        <h2>Cookies</h2>
        <p>We only use cookies required for sign-in and form security. Your light/dark theme choice is stored in your browser.</p>
        <h2>Deleting your account</h2>
        <p>You can ask us to delete your account at any time using the contact below. If you signed in with Google, you can also revoke Galbim’s access from your Google Account security page.</p>
    @else
        <h2>Using the service</h2>
        <p>Galbim Downloader is a university project provided free of charge, as is, with no guarantee of availability.</p>
        <h2>Copyright</h2>
        <p>Only download content you own or are allowed to download. You are fully responsible for how you use the files you download or process.</p>
        <h2>Prohibited use</h2>
        <p>Don’t use this service to attack, overload, or abuse the server, including accessing internal networks or sending excessive automated requests.</p>
        <h2>Accounts</h2>
        <p>Keep your password private. We may disable accounts used for abuse.</p>
    @endif
    <h2>Contact</h2>
    <p>Questions about privacy or the service: <a href="mailto:noreply@galbim.my.id">noreply@galbim.my.id</a> (handled by the project team).</p>
</article>
@endsection
