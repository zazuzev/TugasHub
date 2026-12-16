@extends('layouts.dashboard')

@php($editing = $faculty->exists)
@section('title', $editing ? 'Ubah Fakultas' : 'Tambah Fakultas')
@section('heading', $editing ? 'Ubah Fakultas' : 'Tambah Fakultas')

@section('content')
    <form method="POST" action="{{ $editing ? route('admin.faculties.update', $faculty) : route('admin.faculties.store') }}" class="max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-field name="name" label="Nama fakultas" :value="$faculty->name" required />
        <x-field name="code" label="Kode" :value="$faculty->code" required maxlength="20" />
        <div class="flex gap-2">
            <x-btn type="submit">Simpan</x-btn>
            <x-btn variant="secondary" :href="route('admin.faculties.index')">Batal</x-btn>
        </div>
    </form>
@endsection
