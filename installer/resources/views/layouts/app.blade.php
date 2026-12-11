<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#ff5a1f">
    <meta name="iloveapi-key" content="{{ config('sedot.iloveapi_key') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Galbim Downloader') · Galbim Downloader</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'light'}catch(e){}</script>
</head>
<body>
    <nav class="nav">
        <a href="{{ route('home') }}" class="logo">GALBIM <span>DOWNLOADER</span></a>
        <div class="nav-right">
            <a href="{{ route('home') }}#alat" class="nav-link">Alat PDF & gambar</a>
            <a href="{{ route('download') }}" class="nav-link">Download link</a>
            <button class="icon-btn" id="themeToggle" aria-label="Ganti tema">🌗</button>
        </div>
    </nav>
    <main class="container">@yield('content')</main>
    <footer class="footer">Galbim Downloader — file kamu diproses di browser, tidak disimpan. Unduh hanya konten milikmu atau yang boleh diunduh.</footer>
    <script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>
