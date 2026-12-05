<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FCF9F4">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/icon-192.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.svg">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Playfair:ital,opsz,wght@0,5..1200,500..700;1,5..1200,500..700&family=Spline+Sans+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <title inertia>{{ config('app.name', 'SalonHub') }}</title>

    <script>
        (function() {
            const theme = localStorage.getItem('salonhub_theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="bg-light-background text-light-on-background dark:bg-dark-background dark:text-dark-on-background antialiased">
    @inertia
</body>
</html>
