@extends('layouts.dashboard')

@section('title', 'Profil')
@section('heading', 'Profil')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Informasi akun</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-muted">Nama</dt><dd class="font-semibold">{{ $user->name }}</dd></div>
                <div><dt class="text-muted">Email</dt><dd class="break-words font-semibold">{{ $user->email }}</dd></div>
                <div><dt class="text-muted">Role</dt><dd class="font-semibold">{{ $user->role->label() }}</dd></div>
                <div><dt class="text-muted">{{ $user->student_number ? 'NIM' : 'NIDN' }}</dt><dd class="font-semibold">{{ $user->student_number ?? $user->lecturer_number ?? '-' }}</dd></div>
                <div><dt class="text-muted">Program studi</dt><dd class="font-semibold">{{ $user->studyProgram ? $user->studyProgram->name.' · '.$user->studyProgram->faculty->name : '-' }}</dd></div>
                <div><dt class="text-muted">Status akun</dt><dd><x-badge :tone="$user->is_active ? 'success' : 'danger'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></dd></div>
            </dl>
            <p class="mt-4 text-xs text-muted">Data akun dikelola admin kampus. Hubungi admin jika ada yang perlu diperbarui.</p>
        </section>

        <form method="POST" action="{{ $passwordRoute }}" class="min-w-0 space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">Ganti password</h2>
            <x-field name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />
            <x-field name="password" label="Password baru" type="password" required autocomplete="new-password" hint="Minimal 8 karakter dan berbeda dari password saat ini." />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
            <x-btn type="submit">Simpan password</x-btn>
        </form>
    </div>
@endsection
