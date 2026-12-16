@extends('layouts.dashboard')

@section('title', $course->course_code)
@section('heading', 'Detail Mata Kuliah')

@section('content')
    <x-page-header :title="$course->course_code.' · '.$course->course_name">
        <x-btn variant="secondary" :href="route('student.courses.index')">Kembali</x-btn>
    </x-page-header>
    <p class="mb-2 text-sm text-muted">Dosen: {{ $course->lecturer->name }} · {{ $course->semester }} {{ $course->academic_year }}
        <x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></p>
    @if ($course->description)
        <p class="mb-6 max-w-3xl">{{ $course->description }}</p>
    @endif

    <h3 class="mb-3 font-semibold">Tugas ({{ $assignments->count() }})</h3>
    @if ($assignments->isEmpty())
        <x-empty message="Belum ada tugas yang diterbitkan untuk mata kuliah ini." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Judul</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($assignments as $assignment)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $assignment->title }}</td>
                        <td class="px-4 py-3"><x-dt :value="$assignment->deadline" /></td>
                        <td class="px-4 py-3"><x-btn variant="secondary" :href="route('student.assignments.show', $assignment)">Detail</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
@endsection
