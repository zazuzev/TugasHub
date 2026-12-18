@extends('layouts.dashboard')

@section('title', 'Penilaian')
@section('heading', 'Penilaian')

@section('content')
    @php($published = $submission->grade_published_at !== null)
    <x-page-header :title="$submission->student->name">
        <x-btn variant="secondary" :href="route('lecturer.assignments.submissions', $submission->assignment)">Kembali ke rekap</x-btn>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-2 rounded-xl border border-line bg-surface p-6 text-sm">
            <p><span class="text-muted">Tugas:</span> <span class="font-semibold">{{ $submission->assignment->title }}</span></p>
            <p><span class="text-muted">Mata kuliah:</span> {{ $submission->assignment->course->course_code }} · {{ $submission->assignment->course->course_name }}</p>
            <p><span class="text-muted">NIM:</span> {{ $submission->student->student_number }}</p>
            <p><span class="text-muted">File:</span> <span class="font-semibold">{{ $submission->original_filename }}</span> (<x-filesize :bytes="$submission->file_size" />)</p>
            <p><span class="text-muted">Dikumpulkan:</span> <x-dt :value="$submission->submitted_at" /> <x-submission-status :submission="$submission" /></p>
            <p><span class="text-muted">Status nilai:</span>
                @if ($submission->score === null) <x-badge>Belum dinilai</x-badge>
                @elseif ($published) <x-badge tone="success">Terbit</x-badge>
                @else <x-badge tone="warning">Draf (belum terlihat mahasiswa)</x-badge> @endif</p>
            @if ($submission->graded_at)
                <p class="text-xs text-muted">Terakhir dinilai oleh {{ $submission->grader?->name ?? '-' }}, <x-dt :value="$submission->graded_at" /></p>
            @endif
            <div class="pt-2"><x-btn :href="route('submissions.download', $submission)">Unduh file</x-btn></div>
        </section>

        <form method="POST" action="{{ route('lecturer.submissions.grade.update', $submission) }}" class="space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf @method('PUT')
            <x-field name="score" label="Nilai (0-100)" type="number" step="0.01" min="0" max="100" required
                :value="$submission->score !== null ? number_format((float) $submission->score, 2, '.', '') : null" />
            <div>
                <label for="feedback" class="text-sm font-semibold">Feedback</label>
                <textarea id="feedback" name="feedback" rows="6" maxlength="5000" class="mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">{{ old('feedback', $submission->feedback) }}</textarea>
                @error('feedback')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            @error('action')
                <p role="alert" class="text-sm text-danger">{{ $message }}</p>
            @enderror
            @if ($published)
                <p class="text-xs text-muted">Nilai sudah terbit. Perubahan langsung terlihat oleh mahasiswa dan mereka akan diberi notifikasi pembaruan.</p>
                <x-btn type="submit" name="action" value="save">Simpan perubahan</x-btn>
            @else
                <p class="text-xs text-muted">Draf nilai tidak terlihat oleh mahasiswa sampai diterbitkan.</p>
                <div class="flex flex-wrap gap-2">
                    <x-btn type="submit" name="action" value="save" variant="secondary">Simpan sebagai draf</x-btn>
                    <x-btn type="submit" name="action" value="publish">Simpan dan terbitkan</x-btn>
                </div>
            @endif
        </form>
    </div>

    @if (! $published && $submission->score !== null)
        <form method="POST" action="{{ route('lecturer.submissions.publish', $submission) }}" data-confirm="Terbitkan nilai ini? Mahasiswa akan melihatnya dan menerima notifikasi." class="mt-4">
            @csrf @method('PATCH')
            <x-btn type="submit">Terbitkan nilai tersimpan</x-btn>
        </form>
    @endif

    <section class="mt-8">
        <h3 class="mb-3 font-semibold">Riwayat perubahan nilai</h3>
        @if ($history->isEmpty())
            <x-empty message="Belum ada riwayat penilaian." />
        @else
            <x-table>
                <thead class="border-b border-line bg-background text-muted">
                    <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Oleh</th><th class="px-4 py-3">Nilai</th><th class="px-4 py-3">Feedback</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($history as $entry)
                        @php($m = $entry->metadata ?? [])
                        <tr>
                            <td class="px-4 py-3"><x-dt :value="$entry->created_at" /></td>
                            <td class="px-4 py-3">{{ $entry->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ isset($m['old_score']) ? number_format((float) $m['old_score'], 2) : '-' }} &rarr; {{ isset($m['new_score']) ? number_format((float) $m['new_score'], 2) : '-' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if (($m['old_feedback'] ?? null) === ($m['new_feedback'] ?? null))
                                    <span class="text-muted">Tidak berubah</span>
                                @else
                                    <span class="text-muted">Lama:</span> {{ \Illuminate\Support\Str::limit($m['old_feedback'] ?? '-', 80) }}<br>
                                    <span class="text-muted">Baru:</span> {{ \Illuminate\Support\Str::limit($m['new_feedback'] ?? '-', 80) }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if (! empty($m['published']))
                                    <x-badge tone="success">Terbit</x-badge>
                                @else
                                    <x-badge>Draf</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </section>
@endsection
