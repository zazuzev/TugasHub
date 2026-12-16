@extends('layouts.dashboard')

@section('title', $course->course_code)
@section('heading', 'Detail Mata Kuliah')

@section('content')
    <x-page-header :title="$course->course_code.' · '.$course->course_name">
        <x-btn variant="secondary" :href="route('lecturer.courses.index')">Kembali</x-btn>
    </x-page-header>
    <p class="mb-2 text-sm text-muted">{{ $course->semester }} {{ $course->academic_year }}
        <x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></p>
    @if ($course->description)
        <p class="mb-6 max-w-3xl">{{ $course->description }}</p>
    @endif

    <h3 class="mb-3 font-semibold">Mahasiswa ({{ $students->total() }})</h3>
    @if ($students->isEmpty())
        <x-empty message="Belum ada mahasiswa terdaftar. Admin menambahkan peserta mata kuliah." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIM</th><th class="px-4 py-3">Program studi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($students as $student)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $student->name }}</td>
                        <td class="px-4 py-3">{{ $student->student_number }}</td>
                        <td class="px-4 py-3">{{ $student->studyProgram?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $students->links() }}</div>
    @endif

    <section class="mt-8 rounded-xl border border-line bg-surface p-6">
        <h3 class="font-semibold">Tugas</h3>
        <p class="mt-2 text-sm text-muted">Pembuatan dan daftar tugas tersedia setelah fitur manajemen tugas selesai dibangun.</p>
    </section>
@endsection
