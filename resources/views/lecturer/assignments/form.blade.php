@extends('layouts.dashboard')

@php($editing = $assignment->exists)
@section('title', $editing ? 'Ubah Tugas' : 'Buat Tugas')
@section('heading', $editing ? 'Ubah Tugas' : 'Buat Tugas')

@section('content')
    @if (! $editing && empty($courses))
        <x-empty message="Anda tidak memiliki mata kuliah aktif. Tugas hanya bisa dibuat pada mata kuliah aktif yang Anda ampu.">
            <x-btn :href="route('lecturer.courses.index')">Lihat mata kuliah</x-btn>
        </x-empty>
    @else
        @php($resubmission = session()->hasOldInput() ? (bool) old('allow_resubmission') : $assignment->allow_resubmission)
        @php($selectedExtensions = (array) old('allowed_extensions', $assignment->allowed_extensions))
        <form method="POST" action="{{ $editing ? route('lecturer.assignments.update', $assignment) : route('lecturer.assignments.store') }}" class="max-w-2xl space-y-4 rounded-xl border border-line bg-surface p-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if ($editing)
                <p class="text-sm">Mata kuliah: <span class="font-semibold">{{ $assignment->course->course_code }} · {{ $assignment->course->course_name }}</span> <span class="text-muted">(tidak dapat diubah)</span>
                    <x-assignment-status :status="$assignment->status" /></p>
            @else
                <x-select name="course_id" label="Mata kuliah" :options="$courses" :selected="$selectedCourse" placeholder="Pilih mata kuliah" required />
            @endif

            <x-field name="title" label="Judul tugas" :value="$assignment->title" required maxlength="255" />

            <div>
                <label for="description" class="text-sm font-semibold">Instruksi <span class="text-danger">*</span></label>
                <textarea id="description" name="description" rows="6" required maxlength="10000" class="mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">{{ old('description', $assignment->description) }}</textarea>
                @error('description')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="available_at" label="Tersedia mulai (opsional)" type="datetime-local" :value="$assignment->available_at?->format('Y-m-d\TH:i')" hint="Kosongkan agar tersedia saat diterbitkan." />
                <x-field name="deadline" label="Deadline" type="datetime-local" :value="$assignment->deadline?->format('Y-m-d\TH:i')" required :hint="'Waktu mengikuti zona '.config('app.timezone').'.'" />
            </div>

            <x-field name="max_file_size_mb" label="Ukuran file maksimal (MB)" type="number" min="1" max="20" :value="$editing ? intdiv($assignment->max_file_size_kb, 1024) : 10" required />

            <fieldset>
                <legend class="text-sm font-semibold">Format file yang diizinkan <span class="text-danger">*</span></legend>
                <div class="mt-2 flex flex-wrap gap-4">
                    @foreach (\App\Models\Assignment::DEFAULT_EXTENSIONS as $extension)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="allowed_extensions[]" value="{{ $extension }}" class="h-4 w-4 accent-primary" @checked(in_array($extension, $selectedExtensions, true))>
                            .{{ $extension }}
                        </label>
                    @endforeach
                </div>
                @error('allowed_extensions')
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
                @if ($itemError = collect($errors->get('allowed_extensions.*'))->flatten()->first())
                    <p role="alert" class="mt-1 text-sm text-danger">{{ $itemError }}</p>
                @endif
            </fieldset>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="allow_resubmission" value="1" class="h-4 w-4 accent-primary" @checked($resubmission)>
                Izinkan mahasiswa mengumpulkan ulang sebelum deadline
            </label>

            @error('action')
                <p role="alert" class="text-sm text-danger">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap gap-2">
                @if ($editing)
                    <x-btn type="submit">Simpan perubahan</x-btn>
                @else
                    <x-btn type="submit" name="action" value="draft" variant="secondary">Simpan sebagai draf</x-btn>
                    <x-btn type="submit" name="action" value="publish">Simpan dan terbitkan</x-btn>
                @endif
                <x-btn variant="secondary" :href="route('lecturer.assignments.index')">Batal</x-btn>
            </div>
        </form>
    @endif
@endsection
