@extends('layouts.dashboard')

@section('title', 'Kumpulkan Tugas')
@section('heading', 'Kumpulkan Tugas')

@section('content')
    <x-page-header :title="$assignment->title">
        <x-btn variant="secondary" :href="route('student.assignments.show', $assignment)">Kembali ke tugas</x-btn>
    </x-page-header>

    <div class="max-w-2xl space-y-4">
        <section class="rounded-xl border border-line bg-surface p-6 text-sm">
            <p><span class="text-muted">Mata kuliah:</span> <span class="font-semibold">{{ $assignment->course->course_code }} · {{ $assignment->course->course_name }}</span></p>
            <p class="mt-1"><span class="text-muted">Deadline:</span> <span class="font-semibold"><x-dt :value="$assignment->deadline" /></span>
                @if ($assignment->deadline->isPast()) <x-badge tone="danger">Berakhir</x-badge> @endif</p>
            <p class="mt-1"><span class="text-muted">Format:</span> {{ collect($assignment->allowed_extensions)->map(fn ($e) => '.'.$e)->implode(', ') }}
                · <span class="text-muted">maks.</span> {{ number_format($assignment->max_file_size_kb / 1024, 0) }} MB</p>
            <p class="mt-1"><span class="text-muted">Pengumpulan ulang:</span>
                {{ $assignment->allow_resubmission ? 'Diizinkan sebelum deadline dan sebelum dinilai' : 'Tidak diizinkan' }}</p>
            @if (! $existing && $assignment->deadline->isPast())
                <p role="alert" class="mt-3 rounded-lg bg-warning/10 px-3 py-2 font-semibold text-warning">Deadline sudah lewat. Pengumpulan Anda akan ditandai terlambat.</p>
            @endif
        </section>

        @if ($existing)
            <section class="rounded-xl border border-line bg-surface p-6 text-sm">
                <h3 class="font-semibold">File saat ini</h3>
                <p class="mt-2">{{ $existing->original_filename }} (<x-filesize :bytes="$existing->file_size" />) · <x-dt :value="$existing->submitted_at" />
                    <x-submission-status :submission="$existing" /></p>
                <p class="mt-2 text-muted">File lama tetap tersimpan sampai file pengganti berhasil diunggah.</p>
            </section>
        @endif

        @if ($denyReason)
            <p role="alert" class="rounded-xl border border-line bg-surface p-6 text-sm font-semibold text-danger">{{ $denyReason }}</p>
        @else
            <form method="POST" action="{{ route('student.submissions.store', $assignment) }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-line bg-surface p-6">
                @csrf
                <div>
                    <label for="file" class="text-sm font-semibold">{{ $existing ? 'File pengganti' : 'File tugas' }} <span class="text-danger">*</span></label>
                    <input id="file" name="file" type="file" required
                        accept="{{ collect($assignment->allowed_extensions)->map(fn ($e) => '.'.$e)->implode(',') }}"
                        data-max-bytes="{{ $assignment->max_file_size_kb * 1024 }}"
                        class="mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-1.5 file:font-semibold file:text-white">
                    <p id="file-info" class="mt-1 text-xs text-muted" aria-live="polite"></p>
                    @error('file')
                        <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>
                <x-btn type="submit">{{ $existing ? 'Ganti file' : 'Kumpulkan' }}</x-btn>
            </form>
            <script>
                (function () {
                    var input = document.getElementById('file');
                    var info = document.getElementById('file-info');
                    input.addEventListener('change', function () {
                        var file = input.files[0];
                        if (!file) { info.textContent = ''; return; }
                        var size = file.size >= 1048576 ? (file.size / 1048576).toFixed(1) + ' MB' : Math.ceil(file.size / 1024) + ' KB';
                        var tooBig = file.size > Number(input.dataset.maxBytes);
                        info.textContent = file.name + ' (' + size + ')' + (tooBig ? ' - melebihi batas ukuran, akan ditolak server.' : '');
                        info.className = 'mt-1 text-xs ' + (tooBig ? 'text-danger' : 'text-muted');
                    });
                })();
            </script>
        @endif
    </div>
@endsection
