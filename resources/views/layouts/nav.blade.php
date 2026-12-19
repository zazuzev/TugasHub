@php
    $items = match ($user->role) {
        \App\Enums\Role::Admin => [
            ['admin.dashboard', 'Dashboard', 'admin.dashboard'],
            ['admin.users.index', 'Pengguna', 'admin.users.*'],
            ['admin.faculties.index', 'Fakultas', 'admin.faculties.*'],
            ['admin.study-programs.index', 'Program Studi', 'admin.study-programs.*'],
            ['admin.courses.index', 'Mata Kuliah', 'admin.courses.*'],
            ['admin.enrollments.index', 'Pendaftaran', 'admin.enrollments.*'],
        ],
        \App\Enums\Role::Lecturer => [
            ['lecturer.dashboard', 'Dashboard', 'lecturer.dashboard'],
            ['lecturer.courses.index', 'Mata Kuliah', 'lecturer.courses.*'],
            ['lecturer.assignments.index', 'Tugas', 'lecturer.assignments.*'],
            ['lecturer.profile.show', 'Profil', 'lecturer.profile.*'],
        ],
        \App\Enums\Role::Student => [
            ['student.dashboard', 'Dashboard', 'student.dashboard'],
            ['student.courses.index', 'Mata Kuliah', 'student.courses.*'],
            ['student.assignments.index', 'Tugas', 'student.assignments.*'],
            ['student.submissions.index', 'Pengumpulan', 'student.submissions.*'],
            ['student.notifications.index', 'Notifikasi', 'student.notifications.*'],
            ['student.profile.show', 'Profil', 'student.profile.*'],
        ],
    };
@endphp
@foreach ($items as $item)
    @php($active = request()->routeIs($item[2]))
    <a href="{{ route($item[0]) }}" @if ($active) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm font-semibold {{ $active ? 'bg-primary text-white' : 'text-ink hover:bg-background' }}">{{ $item[1] }}@if ($item[0] === 'student.notifications.index' && $unread > 0) <span class="ml-2 rounded-full bg-danger px-2 py-0.5 text-xs font-bold text-white">{{ $unread }}</span>@endif</a>
@endforeach
