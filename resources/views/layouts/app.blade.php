<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background font-sans text-ink antialiased">
    <header class="bg-primary text-white">
        <div class="mx-auto max-w-3xl px-4 py-4">
            <p class="text-xl font-bold">TugasHub</p>
            <p class="text-sm text-white/80">Satu Tempat untuk Semua Tugas</p>
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-8">
        @yield('content')
    </main>
</body>
</html>
