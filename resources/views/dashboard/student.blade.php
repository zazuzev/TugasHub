@extends('layouts.dashboard')

@section('title', 'Dashboard Mahasiswa')
@section('heading', 'Dashboard Mahasiswa')

@section('content')
    <p class="mb-6 text-muted">Halo, <span class="font-semibold text-ink">{{ auth()->user()->name }}</span>.</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Mata kuliah aktif" :value="$stats['courses']" />
        <x-stat-card label="Belum dikumpulkan" :value="$stats['pending']" tone="warning" />
        <x-stat-card label="Sudah dikumpulkan" :value="$stats['submitted']" tone="success" />
        <x-stat-card label="Sudah dinilai" :value="$stats['graded']" />
    </div>
    <section class="mt-6 rounded-xl border border-line bg-surface p-6">
        <h2 class="font-semibold">Deadline terdekat</h2>
        <p class="mt-2 text-sm text-muted">Daftar tugas dan deadline akan tampil di sini setelah fitur tugas selesai dibangun.</p>
    </section>
@endsection
