@extends('layouts.dashboard')

@section('title', 'Mata Kuliah')
@section('heading', 'Mata Kuliah Saya')

@section('content')
    @if ($courses->isEmpty())
        <x-empty message="Anda belum ditugaskan pada mata kuliah. Hubungi admin kampus." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Mata kuliah</th><th class="px-4 py-3">Periode</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Tugas</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($courses as $course)
                    <tr>
                        <td class="px-4 py-3"><span class="font-semibold">{{ $course->course_code }}</span> {{ $course->course_name }}</td>
                        <td class="px-4 py-3">{{ $course->semester }} {{ $course->academic_year }}</td>
                        <td class="px-4 py-3">{{ $course->students_count }}</td>
                        <td class="px-4 py-3">{{ $course->assignments_count }}</td>
                        <td class="px-4 py-3"><x-badge :tone="$course->is_active ? 'success' : 'gray'">{{ $course->is_active ? 'Aktif' : 'Diarsipkan' }}</x-badge></td>
                        <td class="px-4 py-3"><x-btn variant="secondary" :href="route('lecturer.courses.show', $course)">Detail</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
@endsection
