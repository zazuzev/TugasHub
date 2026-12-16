@extends('layouts.dashboard')

@section('title', 'Mata Kuliah')
@section('heading', 'Mata Kuliah')

@section('content')
    @php($input = 'rounded-lg border border-line bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30')
    <x-page-header title="Daftar Mata Kuliah">
        <x-btn :href="route('admin.courses.create')">Tambah mata kuliah</x-btn>
    </x-page-header>

    <form method="GET" action="{{ route('admin.courses.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama" aria-label="Cari" class="{{ $input }} sm:col-span-2">
        <select name="status" aria-label="Status" class="{{ $input }}">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="archived" @selected(request('status') === 'archived')>Diarsipkan</option>
        </select>
        <x-btn type="submit" variant="secondary">Terapkan filter</x-btn>
    </form>

    @if ($courses->isEmpty())
        <x-empty message="Belum ada mata kuliah yang cocok.">
            <x-btn :href="route('admin.courses.create')">Tambah mata kuliah</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Dosen</th><th class="px-4 py-3">Periode</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($courses as $course)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $course->course_code }}</td>
                        <td class="px-4 py-3">{{ $course->course_name }}</td>
                        <td class="px-4 py-3">{{ $course->lecturer->name }}</td>
                        <td class="px-4 py-3">{{ $course->semester }} {{ $course->academic_year }}</td>
                        <td class="px-4 py-3">{{ $course->students_count }}</td>
                        <td class="px-4 py-3"><x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            <x-btn variant="secondary" :href="route('admin.courses.edit', $course)">Ubah</x-btn>
                            <x-btn variant="secondary" :href="route('admin.enrollments.show', $course)">Peserta</x-btn>
                            <form method="POST" action="{{ route('admin.courses.status', $course) }}" data-confirm="{{ $course->is_active ? 'Arsipkan' : 'Aktifkan' }} mata kuliah {{ $course->course_name }}?">
                                @csrf @method('PATCH')
                                <x-btn type="submit" variant="secondary">{{ $course->is_active ? 'Arsipkan' : 'Aktifkan' }}</x-btn>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $courses->links() }}</div>
    @endif
@endsection
