@extends('layouts.dashboard')

@section('title', 'Program Studi')
@section('heading', 'Program Studi')

@section('content')
    <x-page-header title="Daftar Program Studi">
        <x-btn :href="route('admin.study-programs.create')">Tambah program studi</x-btn>
    </x-page-header>

    @if ($programs->isEmpty())
        <x-empty message="Belum ada program studi.">
            <x-btn :href="route('admin.study-programs.create')">Tambah program studi</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Fakultas</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($programs as $program)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $program->code }}</td>
                        <td class="px-4 py-3">{{ $program->name }}</td>
                        <td class="px-4 py-3">{{ $program->faculty->name }}</td>
                        <td class="px-4 py-3">{{ $program->users_count }}</td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            <x-btn variant="secondary" :href="route('admin.study-programs.edit', $program)">Ubah</x-btn>
                            @if ($program->users_count === 0)
                                <form method="POST" action="{{ route('admin.study-programs.destroy', $program) }}" data-confirm="Hapus program studi {{ $program->name }}?">
                                    @csrf @method('DELETE')
                                    <x-btn type="submit" variant="danger">Hapus</x-btn>
                                </form>
                            @else
                                <span class="self-center text-xs text-muted">Sedang dipakai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $programs->links() }}</div>
    @endif
@endsection
