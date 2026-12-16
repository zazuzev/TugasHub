@extends('layouts.dashboard')

@section('title', $course->course_code)
@section('heading', 'Detail Mata Kuliah')

@section('content')
    <x-page-header :title="$course->course_code.' · '.$course->course_name">
        <x-btn variant="secondary" :href="route('student.courses.index')">Kembali</x-btn>
    </x-page-header>
    <p class="mb-2 text-sm text-muted">Dosen: {{ $course->lecturer->name }} · {{ $course->semester }} {{ $course->academic_year }}
        <x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></p>
    @if ($course->description)
        <p class="mb-6 max-w-3xl">{{ $course->description }}</p>
    @endif

    <section class="rounded-xl border border-line bg-surface p-6">
        <h3 class="font-semibold">Tugas</h3>
        <p class="mt-2 text-sm text-muted">Daftar tugas mata kuliah ini akan tampil di sini setelah fitur manajemen tugas selesai dibangun.</p>
    </section>
@endsection
