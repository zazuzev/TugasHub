@extends('layouts.dashboard')

@section('title', 'Peserta '.$course->course_code)
@section('heading', 'Peserta Mata Kuliah')

@section('content')
    <x-page-header :title="$course->course_code.' · '.$course->course_name">
        <x-btn variant="secondary" :href="route('admin.enrollments.index')">Kembali</x-btn>
    </x-page-header>
    <p class="mb-6 text-sm text-muted">Dosen: {{ $course->lecturer->name }} · {{ $course->semester }} {{ $course->academic_year }}
        @unless ($course->is_active) · <x-badge>Diarsipkan</x-badge> @endunless</p>

    @if ($course->is_active)
        <section class="mb-8 rounded-xl border border-line bg-surface p-6">
            <h3 class="font-semibold">Tambah peserta</h3>
            <form method="GET" action="{{ route('admin.enrollments.show', $course) }}" class="mt-3 flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIM" aria-label="Cari mahasiswa" class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                <x-btn type="submit" variant="secondary">Cari</x-btn>
            </form>

            @if ($candidates->isEmpty())
                <p class="mt-4 text-sm text-muted">Tidak ada mahasiswa aktif yang tersedia untuk ditambahkan.</p>
            @else
                <form method="POST" action="{{ route('admin.enrollments.store', $course) }}" class="mt-4">
                    @csrf
                    @error('student_ids')
                        <p role="alert" class="mb-2 text-sm text-danger">{{ $message }}</p>
                    @enderror
                    @if ($itemError = collect($errors->get('student_ids.*'))->flatten()->first())
                        <p role="alert" class="mb-2 text-sm text-danger">{{ $itemError }}</p>
                    @endif
                    <ul class="max-h-72 divide-y divide-line overflow-y-auto rounded-lg border border-line">
                        @foreach ($candidates as $candidate)
                            <li>
                                <label class="flex cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-background">
                                    <input type="checkbox" name="student_ids[]" value="{{ $candidate->id }}" class="h-4 w-4 accent-primary">
                                    <span class="font-semibold">{{ $candidate->name }}</span>
                                    <span class="text-muted">{{ $candidate->student_number }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    @if ($candidates->count() >= $candidateLimit)
                        <p class="mt-2 text-xs text-muted">Menampilkan maksimal {{ $candidateLimit }} mahasiswa. Gunakan pencarian untuk mempersempit.</p>
                    @endif
                    <x-btn type="submit" class="mt-3">Tambahkan yang dipilih</x-btn>
                </form>
            @endif
        </section>
    @endif

    <h3 class="mb-3 font-semibold">Peserta terdaftar ({{ $members->total() }})</h3>
    @if ($members->isEmpty())
        <x-empty message="Belum ada peserta di mata kuliah ini." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIM</th><th class="px-4 py-3">Program studi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($members as $member)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $member->name }}</td>
                        <td class="px-4 py-3">{{ $member->student_number }}</td>
                        <td class="px-4 py-3">{{ $member->studyProgram?->name ?? '-' }}</td>
                        <td class="px-4 py-3"><x-badge :tone="$member->is_active ? 'success' : 'danger'">{{ $member->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.enrollments.destroy', [$course, $member]) }}" data-confirm="Keluarkan {{ $member->name }} dari mata kuliah ini?">
                                @csrf @method('DELETE')
                                <x-btn type="submit" variant="danger">Keluarkan</x-btn>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $members->links() }}</div>
    @endif
@endsection
