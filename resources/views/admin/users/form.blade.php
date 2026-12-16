@extends('layouts.dashboard')

@php($editing = $user->exists)
@section('title', $editing ? 'Ubah Akun' : 'Tambah Akun')
@section('heading', $editing ? 'Ubah Akun' : 'Tambah Akun')

@section('content')
    <form id="user-form" method="POST" data-fixed-role="{{ $editing ? $user->role->value : '' }}"
        action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        @if ($editing)
            <p class="text-sm">Role: <span class="font-semibold">{{ $user->role->label() }}</span> <span class="text-muted">(tidak dapat diubah)</span></p>
        @else
            <x-select name="role" label="Role" :options="$roles" placeholder="Pilih role" required />
        @endif

        <x-field name="name" label="Nama lengkap" :value="$user->name" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="off" />
        <x-field name="password" label="Password" type="password" :required="! $editing" autocomplete="new-password"
            :hint="$editing ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter. Sampaikan ke pengguna lewat jalur aman.'" />
        <x-select name="study_program_id" label="Program studi" :options="$programs" :selected="$user->study_program_id" placeholder="(Tidak ada)" />

        <div data-for="student"><x-field name="student_number" label="NIM" :value="$user->student_number" maxlength="30" /></div>
        <div data-for="lecturer"><x-field name="lecturer_number" label="NIDN" :value="$user->lecturer_number" maxlength="30" /></div>

        <div class="flex gap-2">
            <x-btn type="submit">Simpan</x-btn>
            <x-btn variant="secondary" :href="route('admin.users.index')">Batal</x-btn>
        </div>
    </form>
    <script>
        (function () {
            var form = document.getElementById('user-form');
            var select = form.querySelector('select[name="role"]');
            var wrappers = form.querySelectorAll('[data-for]');
            function sync() {
                var role = form.dataset.fixedRole || (select ? select.value : '');
                wrappers.forEach(function (w) { w.hidden = w.dataset.for !== role; });
            }
            if (select) { select.addEventListener('change', sync); }
            sync();
        })();
    </script>
@endsection
