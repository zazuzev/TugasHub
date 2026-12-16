@extends('layouts.dashboard')

@section('title', 'Dashboard Dosen')
@section('heading', 'Dashboard Dosen')

@section('content')
    <p class="mb-6 text-muted">Halo, <span class="font-semibold text-ink">{{ auth()->user()->name }}</span>.</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Mata kuliah diampu" :value="$stats['courses']" />
        <x-stat-card label="Tugas aktif" :value="$stats['active_assignments']" />
        <x-stat-card label="Submission masuk" :value="$stats['submissions']" tone="success" />
        <x-stat-card label="Belum dinilai" :value="$stats['ungraded']" tone="warning" />
    </div>
    <section class="mt-6 rounded-xl border border-line bg-surface p-6">
        <h2 class="font-semibold">Tugas terbaru</h2>
        <p class="mt-2 text-sm text-muted">Daftar tugas dan aktivitas pengumpulan akan tampil di sini setelah fitur tugas selesai dibangun.</p>
    </section>
@endsection
