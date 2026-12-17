@extends('layouts.dashboard')

@section('title', 'Riwayat Pengumpulan')
@section('heading', 'Riwayat Pengumpulan')

@section('content')
    @if ($submissions->isEmpty())
        <x-empty message="Anda belum mengumpulkan tugas apa pun.">
            <x-btn :href="route('student.assignments.index')">Lihat daftar tugas</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Tugas</th><th class="px-4 py-3">Mata kuliah</th><th class="px-4 py-3">File</th><th class="px-4 py-3">Dikumpulkan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Nilai</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($submissions as $submission)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $submission->assignment->title }}</td>
                        <td class="px-4 py-3">{{ $submission->assignment->course->course_code }}</td>
                        <td class="px-4 py-3">{{ $submission->original_filename }}</td>
                        <td class="px-4 py-3"><x-dt :value="$submission->submitted_at" /></td>
                        <td class="px-4 py-3"><x-submission-status :submission="$submission" /></td>
                        <td class="px-4 py-3">{{ $submission->grade_published_at ? rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') : '-' }}</td>
                        <td class="px-4 py-3"><x-btn variant="secondary" :href="route('student.submissions.show', $submission)">Detail</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $submissions->links() }}</div>
    @endif
@endsection
