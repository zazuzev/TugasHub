@extends('layouts.dashboard')

@section('title', 'Pendaftaran Peserta')
@section('heading', 'Pendaftaran Peserta')

@section('content')
    <x-page-header title="Pilih mata kuliah" />

    @if ($courses->isEmpty())
        <x-empty message="Belum ada mata kuliah.">
            <x-btn :href="route('admin.courses.create')">Tambah mata kuliah</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Mata kuliah</th><th class="px-4 py-3">Dosen</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($courses as $course)
                    <tr>
                        <td class="px-4 py-3"><span class="font-semibold">{{ $course->course_code }}</span> {{ $course->course_name }}</td>
                        <td class="px-4 py-3">{{ $course->lecturer->name }}</td>
                        <td class="px-4 py-3">{{ $course->students_count }}</td>
                        <td class="px-4 py-3"><x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></td>
                        <td class="px-4 py-3"><x-btn variant="secondary" :href="route('admin.enrollments.show', $course)">Kelola peserta</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $courses->links() }}</div>
    @endif
@endsection
