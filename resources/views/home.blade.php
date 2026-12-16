@extends('layouts.app')

@section('content')
    <section class="rounded-xl border border-line bg-surface p-6">
        <h1 class="text-2xl font-bold">Fondasi aplikasi berjalan</h1>
        <p class="mt-2 text-muted">Login dan dashboard belum tersedia. Keduanya dibuat pada Phase 1.</p>

        @if ($database === true)
            <p role="status" class="mt-4 font-semibold text-success">Database MySQL terhubung.</p>
        @elseif ($database === false)
            <p role="alert" class="mt-4 font-semibold text-danger">Database belum terhubung. Nyalakan MySQL, buat database, lalu periksa file .env.</p>
        @endif
    </section>
@endsection
