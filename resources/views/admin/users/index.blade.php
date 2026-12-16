@extends('layouts.dashboard')

@section('title', 'Pengguna')
@section('heading', 'Pengguna')

@section('content')
    @php($input = 'rounded-lg border border-line bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30')
    <x-page-header title="Daftar Pengguna">
        <x-btn :href="route('admin.users.create')">Tambah pengguna</x-btn>
    </x-page-header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, NIM/NIDN" aria-label="Cari" class="{{ $input }} sm:col-span-2">
        <select name="role" aria-label="Role" class="{{ $input }}">
            <option value="">Semua role</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status" class="{{ $input }}">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <x-btn type="submit" variant="secondary" class="sm:col-span-4 sm:w-fit">Terapkan filter</x-btn>
    </form>

    @if ($users->isEmpty())
        <x-empty message="Tidak ada pengguna yang cocok." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">NIM/NIDN</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $row)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $row->name }}</td>
                        <td class="px-4 py-3">{{ $row->email }}</td>
                        <td class="px-4 py-3">{{ $row->role->label() }}</td>
                        <td class="px-4 py-3">{{ $row->student_number ?? $row->lecturer_number ?? '-' }}</td>
                        <td class="px-4 py-3"><x-badge :tone="$row->is_active ? 'success' : 'danger'">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            <x-btn variant="secondary" :href="route('admin.users.edit', $row)">Ubah</x-btn>
                            @if ($row->is(auth()->user()))
                                <span class="self-center text-xs text-muted">Akun Anda</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.status', $row) }}" data-confirm="{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $row->name }}?">
                                    @csrf @method('PATCH')
                                    <x-btn type="submit" :variant="$row->is_active ? 'danger' : 'secondary'">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-btn>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
@endsection
