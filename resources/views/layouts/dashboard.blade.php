<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background font-sans text-ink antialiased">
    @php($user = auth()->user())
    <div id="overlay" class="fixed inset-0 z-20 hidden bg-black/40 md:hidden"></div>
    <div class="flex min-h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full flex-col border-r border-line bg-surface p-4 transition-transform md:static md:translate-x-0">
            <div class="mb-6 px-2">
                <p class="text-xl font-bold text-primary">TugasHub</p>
                <p class="text-xs text-muted">Satu Tempat untuk Semua Tugas</p>
            </div>
            <nav class="flex-1 space-y-1" aria-label="Navigasi utama">
                <a href="{{ route($user->role->dashboardRoute()) }}" aria-current="page" class="block rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-white">Dashboard</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-line px-3 py-2 text-left text-sm font-semibold hover:bg-background focus:outline-none focus:ring-2 focus:ring-primary/30">Keluar</button>
            </form>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3">
                <button id="menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false" class="rounded-lg border border-line px-3 py-2 text-sm font-semibold md:hidden">Menu</button>
                <h1 class="text-lg font-semibold">@yield('heading', 'Dashboard')</h1>
                <div class="text-right text-sm">
                    <p class="font-semibold">{{ $user->name }}</p>
                    <p class="text-muted">{{ $user->role->label() }}</p>
                </div>
            </header>
            <main class="flex-1 p-4 md:p-8">
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        (function () {
            var toggle = document.getElementById('menu-toggle');
            var sidebar = document.getElementById('sidebar');
            var overlay = document.getElementById('overlay');
            function setOpen(open) {
                sidebar.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            toggle.addEventListener('click', function () { setOpen(sidebar.classList.contains('-translate-x-full')); });
            overlay.addEventListener('click', function () { setOpen(false); });
        })();
    </script>
</body>
</html>
