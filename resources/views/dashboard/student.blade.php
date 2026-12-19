@extends('layouts.dashboard')

@section('title', 'Dashboard Mahasiswa')
@section('heading', 'Dashboard Mahasiswa')

@section('content')
    <p class="mb-6 text-muted">Halo, <span class="font-semibold text-ink">{{ auth()->user()->name }}</span>.</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Mata kuliah aktif" :value="$stats['courses']" />
        <x-stat-card label="Belum dikumpulkan" :value="$stats['pending']" tone="warning" />
        <x-stat-card label="Sudah dikumpulkan" :value="$stats['submitted']" tone="success" />
        <x-stat-card label="Sudah dinilai" :value="$stats['graded']" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Deadline terdekat</h2>
            @if ($deadlines->isEmpty())
                <p class="mt-2 text-sm text-muted">Tidak ada tugas yang menunggu. Tugas yang belum Anda kumpulkan akan muncul di sini.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($deadlines as $assignment)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('student.assignments.show', $assignment) }}" class="font-semibold text-primary hover:underline">{{ $assignment->title }}</a>
                                <p class="text-xs text-muted">{{ $assignment->course->course_code }} · <x-dt :value="$assignment->deadline" /></p>
                            </div>
                            <x-badge tone="success">{{ $assignment->deadline->diffForHumans() }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0 rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Terlewat dan belum dikumpulkan</h2>
            @if ($overdue->isEmpty())
                <p class="mt-2 text-sm text-muted">Tidak ada tugas yang terlewat.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($overdue as $assignment)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('student.assignments.show', $assignment) }}" class="font-semibold text-primary hover:underline">{{ $assignment->title }}</a>
                                <p class="text-xs text-muted">{{ $assignment->course->course_code }} · <x-dt :value="$assignment->deadline" /></p>
                            </div>
                            <x-btn variant="secondary" :href="route('student.submissions.create', $assignment)">Kumpulkan (terlambat)</x-btn>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0 rounded-xl border border-line bg-surface p-6 lg:col-span-2">
            <h2 class="font-semibold">Aktivitas pengumpulan terbaru</h2>
            @if ($recent->isEmpty())
                <p class="mt-2 text-sm text-muted">Anda belum mengumpulkan tugas apa pun.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($recent as $submission)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('student.submissions.show', $submission) }}" class="font-semibold text-primary hover:underline">{{ $submission->assignment->title }}</a>
                                <p class="text-xs text-muted">{{ $submission->assignment->course->course_code }} · {{ $submission->original_filename }} · <x-dt :value="$submission->submitted_at" /></p>
                            </div>
                            <div class="flex gap-2">
                                <x-submission-status :submission="$submission" />
                                @if ($submission->grade_published_at) <x-badge tone="success">Nilai terbit</x-badge> @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
