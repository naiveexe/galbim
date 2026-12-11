<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#ff5a1f">
    <meta name="iloveapi-key" content="{{ config('sedot.iloveapi_key') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="galbim-user" content="{{ auth()->check() ? '1' : '0' }}">
    <title>@yield('title', 'Galbim Downloader') · Galbim Downloader</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'light'}catch(e){}</script>
</head>
<body>
    <nav class="nav">
        <a href="{{ route('home') }}" class="logo notranslate" translate="no">GALBIM <span>DOWNLOADER</span></a>
        <div class="nav-right">
            <a href="{{ route('home') }}#tools" class="nav-link">PDF & image tools</a>
            <a href="{{ route('download') }}" class="nav-link">Download link</a>
            <button class="icon-btn" id="themeToggle" aria-label="Toggle theme">🌗</button>
            @auth
                <details class="user-menu">
                    <summary>
                        @if (auth()->user()->avatar)<img src="{{ auth()->user()->avatar }}" alt="" referrerpolicy="no-referrer">@else<span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>@endif
                    </summary>
                    <div class="user-pop card">
                        <strong>{{ auth()->user()->name }}</strong>
                        <span class="small muted">{{ auth()->user()->email }}</span>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm btn-block">Sign out</button></form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm">Sign in</a>
            @endauth
        </div>
    </nav>
    <main class="container">
        @if (session('status') && ! request()->routeIs('login', 'register', 'password.*'))<div class="notice ok">{{ session('status') }}</div>@endif
        @yield('content')
    </main>
    <footer class="footer">Galbim Downloader — your files are processed in your browser and never stored. Only download content you own or are allowed to download. · <a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></footer>
    <script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>
