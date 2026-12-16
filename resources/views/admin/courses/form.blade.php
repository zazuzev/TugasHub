@extends('layouts.dashboard')

@php($editing = $course->exists)
@section('title', $editing ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah')
@section('heading', $editing ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah')

@section('content')
    @if (empty($lecturers))
        <x-empty message="Belum ada dosen aktif. Buat akun dosen terlebih dahulu.">
            <x-btn :href="route('admin.users.create')">Tambah akun</x-btn>
        </x-empty>
    @else
        <form method="POST" action="{{ $editing ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-field name="course_code" label="Kode mata kuliah" :value="$course->course_code" required maxlength="20" />
            <x-field name="course_name" label="Nama mata kuliah" :value="$course->course_name" required />
            <x-select name="lecturer_id" label="Dosen pengampu" :options="$lecturers" :selected="$course->lecturer_id" placeholder="Pilih dosen" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="semester" label="Semester" :options="$semesters" :selected="$course->semester" placeholder="Pilih semester" required />
                <x-field name="academic_year" label="Tahun ajaran" :value="$course->academic_year ?? '2026/2027'" required placeholder="2026/2027" maxlength="9" />
            </div>
            <div>
                <label for="description" class="text-sm font-semibold">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">{{ old('description', $course->description) }}</textarea>
                @error('description')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex gap-2">
                <x-btn type="submit">Simpan</x-btn>
                <x-btn variant="secondary" :href="route('admin.courses.index')">Batal</x-btn>
            </div>
        </form>
    @endif
@endsection
