@extends('layouts.dashboard')

@php($editing = $program->exists)
@section('title', $editing ? 'Ubah Program Studi' : 'Tambah Program Studi')
@section('heading', $editing ? 'Ubah Program Studi' : 'Tambah Program Studi')

@section('content')
    @if (empty($faculties))
        <x-empty message="Belum ada fakultas. Buat fakultas terlebih dahulu.">
            <x-btn :href="route('admin.faculties.create')">Tambah fakultas</x-btn>
        </x-empty>
    @else
        <form method="POST" action="{{ $editing ? route('admin.study-programs.update', $program) : route('admin.study-programs.store') }}" class="max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-select name="faculty_id" label="Fakultas" :options="$faculties" :selected="$program->faculty_id" placeholder="Pilih fakultas" required />
            <x-field name="name" label="Nama program studi" :value="$program->name" required />
            <x-field name="code" label="Kode" :value="$program->code" required maxlength="20" />
            <div class="flex gap-2">
                <x-btn type="submit">Simpan</x-btn>
                <x-btn variant="secondary" :href="route('admin.study-programs.index')">Batal</x-btn>
            </div>
        </form>
    @endif
@endsection
