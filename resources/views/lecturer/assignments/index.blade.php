@extends('layouts.dashboard')

@section('title', 'Tugas')
@section('heading', 'Tugas')

@section('content')
    @php($input = 'rounded-lg border border-line bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30')
    <x-page-header title="Daftar Tugas">
        <x-btn :href="route('lecturer.assignments.create')">Buat tugas</x-btn>
    </x-page-header>

    <form method="GET" action="{{ route('lecturer.assignments.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <select name="course" aria-label="Mata kuliah" class="{{ $input }} sm:col-span-2">
            <option value="">Semua mata kuliah</option>
            @foreach ($courses as $id => $label)
                <option value="{{ $id }}" @selected((string) request('course') === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status" class="{{ $input }}">
            <option value="">Semua status</option>
            <option value="draft" @selected(request('status') === 'draft')>Draf</option>
            <option value="published" @selected(request('status') === 'published')>Terbit</option>
            <option value="archived" @selected(request('status') === 'archived')>Diarsipkan</option>
        </select>
        <x-btn type="submit" variant="secondary">Terapkan filter</x-btn>
    </form>

    @if ($assignments->isEmpty())
        <x-empty message="Belum ada tugas yang cocok. Buat tugas pertama untuk mata kuliah Anda.">
            <x-btn :href="route('lecturer.assignments.create')">Buat tugas</x-btn>
        </x-empty>
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Judul</th><th class="px-4 py-3">Mata kuliah</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Pengumpulan</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($assignments as $assignment)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $assignment->title }}</td>
                        <td class="px-4 py-3">{{ $assignment->course->course_code }}</td>
                        <td class="px-4 py-3"><x-dt :value="$assignment->deadline" /></td>
                        <td class="px-4 py-3"><x-assignment-status :status="$assignment->status" /></td>
                        <td class="px-4 py-3">{{ $assignment->submissions_count }}</td>
                        <td class="flex flex-wrap gap-2 px-4 py-3">
                            <x-btn variant="secondary" :href="route('lecturer.assignments.edit', $assignment)">Ubah</x-btn>
                            @if ($assignment->status !== \App\Enums\AssignmentStatus::Draft)
                                <x-btn variant="secondary" :href="route('lecturer.assignments.submissions', $assignment)">Pengumpulan</x-btn>
                            @endif
                            @if ($assignment->status !== \App\Enums\AssignmentStatus::Published)
                                <form method="POST" action="{{ route('lecturer.assignments.publish', $assignment) }}" data-confirm="Terbitkan tugas ini? Mahasiswa akan dapat melihatnya.">
                                    @csrf @method('PATCH')
                                    <x-btn type="submit">{{ $assignment->status === \App\Enums\AssignmentStatus::Archived ? 'Terbitkan lagi' : 'Terbitkan' }}</x-btn>
                                </form>
                            @endif
                            @if ($assignment->status !== \App\Enums\AssignmentStatus::Archived)
                                <form method="POST" action="{{ route('lecturer.assignments.archive', $assignment) }}" data-confirm="Arsipkan tugas ini? Tugas disembunyikan dari mahasiswa.">
                                    @csrf @method('PATCH')
                                    <x-btn type="submit" variant="secondary">Arsipkan</x-btn>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $assignments->links() }}</div>
    @endif
@endsection
