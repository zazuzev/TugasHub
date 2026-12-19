@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    @php($field = 'mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30')
    <section class="mx-auto max-w-md rounded-xl border border-line bg-surface p-6">
        <h1 class="text-xl font-bold">Masuk ke TugasHub</h1>
        <p class="mt-1 text-sm text-muted">Gunakan akun kampus yang diberikan oleh admin.</p>

        @if (session('status'))
            <p role="status" class="mt-4 rounded-lg bg-success/10 px-3 py-2 text-sm font-semibold text-success">{{ session('status') }}</p>
        @endif

        <form id="login-form" method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="text-sm font-semibold">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="{{ $field }}">
                @error('email')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="text-sm font-semibold">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="{{ $field }}">
                @error('password')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <button id="login-button" type="submit" class="w-full rounded-lg bg-primary px-4 py-2 font-semibold text-white hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-60">Masuk</button>
        </form>
        <p class="mt-4 text-center text-sm text-muted">Lupa password atau belum punya akun? Hubungi admin kampus.</p>
    </section>
    <script>
        document.getElementById('login-form').addEventListener('submit', function () {
            var button = document.getElementById('login-button');
            button.disabled = true;
            button.textContent = 'Memproses…';
        });
    </script>
@endsection
