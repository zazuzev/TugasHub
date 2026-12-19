@extends('layouts.dashboard')

@section('title', 'Dashboard Dosen')
@section('heading', 'Dashboard Dosen')

@section('content')
    <p class="mb-6 text-muted">Halo, <span class="font-semibold text-ink">{{ auth()->user()->name }}</span>.</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Mata kuliah diampu" :value="$stats['courses']" />
        <x-stat-card label="Tugas aktif" :value="$stats['active_assignments']" />
        <x-stat-card label="Submission masuk" :value="$stats['submissions']" tone="success" />
        <x-stat-card label="Belum dinilai" :value="$stats['ungraded']" tone="warning" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-xl border border-line bg-surface p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">Tugas terbaru</h2>
                <x-btn variant="secondary" :href="route('lecturer.assignments.index')">Semua tugas</x-btn>
            </div>
            @if ($recentAssignments->isEmpty())
                <p class="mt-2 text-sm text-muted">Anda belum membuat tugas.</p>
                <div class="mt-3"><x-btn :href="route('lecturer.assignments.create')">Buat tugas</x-btn></div>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($recentAssignments as $assignment)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('lecturer.assignments.edit', $assignment) }}" class="font-semibold text-primary hover:underline">{{ $assignment->title }}</a>
                                <p class="text-xs text-muted">{{ $assignment->course->course_code }} · Deadline <x-dt :value="$assignment->deadline" /></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-assignment-status :status="$assignment->status" />
                                @if ($assignment->status !== \App\Enums\AssignmentStatus::Draft)
                                    <a href="{{ route('lecturer.assignments.submissions', $assignment) }}" class="text-xs font-semibold text-primary hover:underline">Terkumpul {{ $assignment->submissions_count }}/{{ $assignment->course->students_count }}</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0 rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Pengumpulan terbaru</h2>
            @if ($recentSubmissions->isEmpty())
                <p class="mt-2 text-sm text-muted">Belum ada pengumpulan masuk.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($recentSubmissions as $submission)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('lecturer.submissions.grade', $submission) }}" class="font-semibold text-primary hover:underline">{{ $submission->student->name }}</a>
                                <p class="text-xs text-muted">{{ $submission->assignment->title }} · <x-dt :value="$submission->submitted_at" /></p>
                            </div>
                            <div class="flex gap-2">
                                <x-submission-status :submission="$submission" />
                                @if ($submission->score === null) <x-badge>Belum dinilai</x-badge>
                                @elseif ($submission->grade_published_at) <x-badge tone="success">Terbit</x-badge>
                                @else <x-badge tone="warning">Draf nilai</x-badge> @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
