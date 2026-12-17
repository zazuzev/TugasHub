@extends('layouts.dashboard')

@section('title', 'Detail Pengumpulan')
@section('heading', 'Detail Pengumpulan')

@section('content')
    <x-page-header :title="$submission->assignment->title">
        <x-btn variant="secondary" :href="route('student.submissions.index')">Riwayat</x-btn>
    </x-page-header>

    <div class="max-w-2xl space-y-4">
        <section class="space-y-2 rounded-xl border border-line bg-surface p-6 text-sm">
            <p><span class="text-muted">Mata kuliah:</span> <span class="font-semibold">{{ $submission->assignment->course->course_code }} · {{ $submission->assignment->course->course_name }}</span></p>
            <p><span class="text-muted">File:</span> <span class="font-semibold">{{ $submission->original_filename }}</span> (<x-filesize :bytes="$submission->file_size" />)</p>
            <p><span class="text-muted">Dikumpulkan:</span> <x-dt :value="$submission->submitted_at" /> <x-submission-status :submission="$submission" /></p>
            <p><span class="text-muted">Deadline:</span> <x-dt :value="$submission->assignment->deadline" /></p>
            <div class="flex flex-wrap gap-2 pt-2">
                <x-btn :href="route('submissions.download', $submission)">Unduh file</x-btn>
                <x-btn variant="secondary" :href="route('student.assignments.show', $submission->assignment)">Lihat tugas</x-btn>
                @unless ($denyReason)
                    <x-btn variant="secondary" :href="route('student.submissions.create', $submission->assignment)">Ganti file</x-btn>
                @endunless
            </div>
            @if ($denyReason)
                <p class="pt-1 text-muted">{{ $denyReason }}</p>
            @endif
        </section>

        {{-- Nilai dan feedback hanya tampil setelah dipublikasikan dosen. --}}
        @if ($submission->grade_published_at)
            <section class="rounded-xl border border-line bg-surface p-6 text-sm">
                <h3 class="font-semibold">Penilaian</h3>
                <p class="mt-2"><span class="text-muted">Nilai:</span> <span class="text-lg font-bold text-primary">{{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }}</span></p>
                @if ($submission->feedback)
                    <p class="mt-2 text-muted">Feedback</p>
                    <div class="mt-1">{!! nl2br(e($submission->feedback)) !!}</div>
                @endif
            </section>
        @else
            <p class="rounded-xl border border-line bg-surface p-6 text-sm text-muted">Belum ada nilai yang dipublikasikan.</p>
        @endif
    </div>
@endsection
