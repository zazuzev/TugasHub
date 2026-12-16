@extends('layouts.dashboard')

@section('title', 'Fakultas')
@section('heading', 'Fakultas')

@section('content')
    <x-page-header title="Daftar Fakultas">
        <x-btn :href="route('admin.faculties.create')">Tambah fakultas</x-btn>
    </x-page-header>

    @if ($faculties->isEmpty())
        <x-empty message="Belum ada fakultas. Buat fakultas terlebih dahulu sebelum program studi.">
            <x-btn :href="route('admin.faculties.create')">Tambah fakultas</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Program studi</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($faculties as $faculty)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $faculty->code }}</td>
                        <td class="px-4 py-3">{{ $faculty->name }}</td>
                        <td class="px-4 py-3">{{ $faculty->study_programs_count }}</td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            <x-btn variant="secondary" :href="route('admin.faculties.edit', $faculty)">Ubah</x-btn>
                            @if ($faculty->study_programs_count === 0)
                                <form method="POST" action="{{ route('admin.faculties.destroy', $faculty) }}" data-confirm="Hapus fakultas {{ $faculty->name }}?">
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
        <div class="mt-4">{{ $faculties->links() }}</div>
    @endif
@endsection
