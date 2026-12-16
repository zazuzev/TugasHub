@extends('layouts.dashboard')

@section('title', 'Tugas')
@section('heading', 'Tugas')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['upcoming' => 'Belum berakhir', 'past' => 'Sudah berakhir', 'all' => 'Semua'] as $key => $label)
            <x-btn :href="route('student.assignments.index', ['filter' => $key])" :variant="$filter === $key ? 'primary' : 'secondary'" :aria-current="$filter === $key ? 'page' : null">{{ $label }}</x-btn>
        @endforeach
    </div>

    @if ($assignments->isEmpty())
        <x-empty message="Tidak ada tugas pada kategori ini. Tugas muncul setelah dosen menerbitkannya." />
    @else
        <x-table>
            <thead class="border-b border-line bg-background text-muted">
                <tr><th class="px-4 py-3">Judul</th><th class="px-4 py-3">Mata kuliah</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($assignments as $assignment)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $assignment->title }}</td>
                        <td class="px-4 py-3">{{ $assignment->course->course_code }}</td>
                        <td class="px-4 py-3"><x-dt :value="$assignment->deadline" /></td>
                        <td class="px-4 py-3">
                            @if ($assignment->deadline->isPast())
                                <x-badge tone="danger">Berakhir</x-badge>
                            @else
                                <x-badge tone="success">{{ $assignment->deadline->diffForHumans() }}</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3"><x-btn variant="secondary" :href="route('student.assignments.show', $assignment)">Detail</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $assignments->links() }}</div>
    @endif
@endsection
