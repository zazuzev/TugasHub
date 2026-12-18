@extends('layouts.dashboard')

@section('title', 'Pengumpulan Tugas')
@section('heading', 'Pengumpulan Tugas')

@section('content')
    @php($input = 'rounded-lg border border-line bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30')
    <x-page-header :title="$assignment->title">
        <x-btn variant="secondary" :href="route('lecturer.assignments.index')">Daftar tugas</x-btn>
    </x-page-header>
    <p class="mb-4 text-sm text-muted">{{ $assignment->course->course_code }} · {{ $assignment->course->course_name }} · Deadline <x-dt :value="$assignment->deadline" />
        <x-assignment-status :status="$assignment->status" /></p>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card label="Peserta" :value="$summary['students']" />
        <x-stat-card label="Sudah mengumpulkan" :value="$summary['submitted']" tone="success" />
        <x-stat-card label="Belum mengumpulkan" :value="$summary['missing']" tone="danger" />
        <x-stat-card label="Belum dinilai" :value="$summary['ungraded']" tone="warning" />
        <x-stat-card label="Nilai terbit" :value="$summary['published']" />
    </div>

    <form method="GET" action="{{ route('lecturer.assignments.submissions', $assignment) }}" class="mb-4 flex flex-wrap gap-3">
        <select name="status" aria-label="Filter status" class="{{ $input }}">
            <option value="">Semua peserta</option>
            @foreach (['missing' => 'Belum mengumpulkan', 'ontime' => 'Tepat waktu', 'late' => 'Terlambat', 'ungraded' => 'Belum dinilai', 'graded' => 'Sudah dinilai', 'published' => 'Nilai terbit'] as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-btn type="submit" variant="secondary">Terapkan filter</x-btn>
    </form>

    @if ($students->isEmpty())
        <x-empty message="Tidak ada peserta yang cocok dengan filter ini." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Mahasiswa</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Dikumpulkan</th><th class="px-4 py-3">Nilai</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($students as $student)
                    @php($submission = $student->submissions->first())
                    <tr>
                        <td class="px-4 py-3"><span class="font-semibold">{{ $student->name }}</span><br><span class="text-xs text-muted">{{ $student->student_number }}</span></td>
                        <td class="px-4 py-3">
                            @if ($submission) <x-submission-status :submission="$submission" /> @else <x-badge tone="danger">Belum mengumpulkan</x-badge> @endif
                        </td>
                        <td class="px-4 py-3">@if ($submission) <x-dt :value="$submission->submitted_at" /> @else - @endif</td>
                        <td class="px-4 py-3">
                            @if ($submission && $submission->score !== null)
                                {{ number_format((float) $submission->score, 2) }}
                                <x-badge :tone="$submission->grade_published_at ? 'success' : 'gray'">{{ $submission->grade_published_at ? 'Terbit' : 'Draf' }}</x-badge>
                            @else - @endif
                        </td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            @if ($submission)
                                <x-btn :href="route('lecturer.submissions.grade', $submission)">{{ $submission->score === null ? 'Nilai' : 'Lihat / ubah nilai' }}</x-btn>
                                <x-btn variant="secondary" :href="route('submissions.download', $submission)">Unduh</x-btn>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $students->links() }}</div>
    @endif
@endsection
