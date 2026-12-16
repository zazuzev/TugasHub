@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')

@section('content')
    <p class="mb-6 text-muted">Halo, <span class="font-semibold text-ink">{{ auth()->user()->name }}</span>.</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Mahasiswa" :value="$stats['students']" />
        <x-stat-card label="Dosen" :value="$stats['lecturers']" />
        <x-stat-card label="Akun nonaktif" :value="$stats['inactive']" tone="danger" />
        <x-stat-card label="Fakultas" :value="$stats['faculties']" />
        <x-stat-card label="Program studi" :value="$stats['study_programs']" />
        <x-stat-card label="Mata kuliah" :value="$stats['courses']" />
    </div>
@endsection
