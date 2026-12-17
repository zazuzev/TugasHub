@extends('layouts.dashboard')

@section('title', $assignment->title)
@section('heading', 'Detail Tugas')

@section('content')
    <x-page-header :title="$assignment->title">
        <x-btn variant="secondary" :href="route('student.assignments.index')">Kembali</x-btn>
    </x-page-header>

    @if ($deadlineChange)
        <p role="status" class="mb-4 rounded-lg bg-warning/10 px-4 py-3 text-sm font-semibold text-warning">
            Deadline telah diperbarui oleh dosen pada <x-dt :value="$deadlineChange->created_at" />.
            @if (! empty($deadlineChange->metadata['from']))
                Sebelumnya: <x-dt :value="\Illuminate\Support\Carbon::parse($deadlineChange->metadata['from'])->setTimezone(config('app.timezone'))" />.
            @endif
        </p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-line bg-surface p-6 lg:col-span-2">
            <h3 class="font-semibold">Instruksi</h3>
            <div class="mt-3 text-sm leading-relaxed">{!! nl2br(e($assignment->description)) !!}</div>
        </section>

        <aside class="space-y-3 rounded-xl border border-line bg-surface p-6 text-sm">
            <p><span class="text-muted">Mata kuliah</span><br>
                <a class="font-semibold text-primary hover:underline" href="{{ route('student.courses.show', $assignment->course) }}">{{ $assignment->course->course_code }} · {{ $assignment->course->course_name }}</a></p>
            <p><span class="text-muted">Dosen</span><br><span class="font-semibold">{{ $assignment->course->lecturer->name }}</span></p>
            @if ($assignment->available_at)
                <p><span class="text-muted">Tersedia sejak</span><br><x-dt :value="$assignment->available_at" /></p>
            @endif
            <p><span class="text-muted">Deadline</span><br><span class="font-semibold"><x-dt :value="$assignment->deadline" /></span><br>
                @if ($assignment->deadline->isPast())
                    <x-badge tone="danger">Berakhir</x-badge>
                @else
                    <x-badge tone="success">{{ $assignment->deadline->diffForHumans() }}</x-badge>
                @endif
            </p>
            <p><span class="text-muted">Format file</span><br>{{ collect($assignment->allowed_extensions)->map(fn ($e) => '.'.$e)->implode(', ') }}</p>
            <p><span class="text-muted">Ukuran maksimal</span><br>{{ number_format($assignment->max_file_size_kb / 1024, 0) }} MB</p>
            <p><span class="text-muted">Pengumpulan ulang</span><br>{{ $assignment->allow_resubmission ? 'Diizinkan sebelum deadline' : 'Tidak diizinkan' }}</p>
        </aside>
    </div>

    <section class="mt-6 rounded-xl border border-line bg-surface p-6">
        <h3 class="font-semibold">Pengumpulan Anda</h3>
        @if ($submission)
            <p class="mt-2 text-sm">
                <x-submission-status :submission="$submission" />
                <span class="font-semibold">{{ $submission->original_filename }}</span>
                (<x-filesize :bytes="$submission->file_size" />) · <x-dt :value="$submission->submitted_at" />
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-btn variant="secondary" :href="route('student.submissions.show', $submission)">Lihat detail</x-btn>
                @unless ($denyReason)
                    <x-btn :href="route('student.submissions.create', $assignment)">Ganti file</x-btn>
                @endunless
            </div>
            @if ($denyReason)
                <p class="mt-3 text-sm text-muted">{{ $denyReason }}</p>
            @endif
        @else
            <p class="mt-2 text-sm text-muted">Anda belum mengumpulkan tugas ini.
                @if ($assignment->deadline->isPast())
                    Deadline sudah lewat; pengumpulan akan ditandai terlambat.
                @endif
            </p>
            <div class="mt-3"><x-btn :href="route('student.submissions.create', $assignment)">Kumpulkan tugas</x-btn></div>
        @endif
    </section>
@endsection
