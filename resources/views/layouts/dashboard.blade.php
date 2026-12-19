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
    @php
        $user = auth()->user();
        $isStudent = $user->hasRole(\App\Enums\Role::Student);
        $unread = $isStudent ? $user->notifications()->unread()->count() : 0;
        $profileRoute = $isStudent ? 'student.profile.show' : ($user->hasRole(\App\Enums\Role::Lecturer) ? 'lecturer.profile.show' : null);
        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    @endphp
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-3 focus:py-2 focus:text-white">Lewati ke konten</a>
    <div id="overlay" class="fixed inset-0 z-20 hidden bg-black/40 md:hidden"></div>
    <div class="flex min-h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full flex-col overflow-y-auto border-r border-line bg-surface p-4 transition-transform md:static md:translate-x-0">
            <div class="mb-6 px-2">
                <p class="text-xl font-bold text-primary">TugasHub</p>
                <p class="text-xs text-muted">Satu Tempat untuk Semua Tugas</p>
            </div>
            <nav class="flex-1 space-y-1" aria-label="Navigasi utama">
                @include('layouts.nav')
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-line px-3 py-2 text-left text-sm font-semibold hover:bg-background focus:outline-none focus:ring-2 focus:ring-primary/30">Keluar</button>
            </form>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 flex items-center gap-3 border-b border-line bg-surface px-4 py-3">
                <button id="menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false" class="shrink-0 rounded-lg border border-line px-3 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary/30 md:hidden">Menu</button>
                <h1 class="min-w-0 flex-1 truncate text-lg font-semibold">@yield('heading', 'Dashboard')</h1>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($isStudent)
                        <a href="{{ route('student.notifications.index') }}" aria-label="Notifikasi{{ $unread > 0 ? ', '.$unread.' belum dibaca' : '' }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line hover:bg-background focus:outline-none focus:ring-2 focus:ring-primary/30">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 17h5l-1.4-1.4a2 2 0 0 1-.6-1.4V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0m6 0H9"/></svg>
                            @if ($unread > 0)
                                <span class="absolute -right-1 -top-1 min-w-5 rounded-full bg-danger px-1 text-center text-xs font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
                            @endif
                        </a>
                    @endif
                    @if ($profileRoute)
                        <a href="{{ route($profileRoute) }}" aria-label="Profil {{ $user->name }}" class="flex items-center gap-2 rounded-lg p-1 hover:bg-background focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @else
                        <div class="flex items-center gap-2 p-1">
                    @endif
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-white" aria-hidden="true">{{ $initial }}</span>
                        <span class="hidden max-w-40 text-left text-sm leading-tight sm:block">
                            <span class="block truncate font-semibold">{{ $user->name }}</span>
                            <span class="block text-muted">{{ $user->role->label() }}</span>
                        </span>
                    @if ($profileRoute)
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            </header>
            <main id="konten" class="min-w-0 flex-1 p-4 md:p-8">
                @foreach (['success' => 'bg-success/10 text-success', 'error' => 'bg-danger/10 text-danger'] as $key => $tone)
                    @if (session($key))
                        <p role="{{ $key === 'error' ? 'alert' : 'status' }}" class="mb-4 rounded-lg px-4 py-3 text-sm font-semibold {{ $tone }}">{{ session($key) }}</p>
                    @endif
                @endforeach
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        (function () {
            var toggle = document.getElementById('menu-toggle');
            var sidebar = document.getElementById('sidebar');
            var overlay = document.getElementById('overlay');
            var desktop = window.matchMedia('(min-width: 768px)');
            function setOpen(open) {
                sidebar.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open && !desktop.matches);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            toggle.addEventListener('click', function () { setOpen(sidebar.classList.contains('-translate-x-full')); });
            overlay.addEventListener('click', function () { setOpen(false); });
            sidebar.addEventListener('click', function (event) { if (event.target.closest('a')) { setOpen(false); } });
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { setOpen(false); } });
            desktop.addEventListener('change', function () { setOpen(false); });
        })();
    </script>
    <script>
        // Konfirmasi tindakan berisiko (data-confirm) dan status loading pada semua form.
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }
            var button = event.submitter || form.querySelector('button[type="submit"]');
            if (button) {
                setTimeout(function () { button.disabled = true; button.textContent = 'Memproses…'; }, 0);
            }
        });
        window.addEventListener('pageshow', function (event) { if (event.persisted) { window.location.reload(); } });
    </script>
</body>
</html>
