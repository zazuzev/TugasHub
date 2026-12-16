<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class UserController extends Controller
{
    private const PROFILE_FIELDS = ['name', 'email', 'password', 'study_program_id', 'student_number', 'lecturer_number'];

    public function __construct(private ActivityLogger $log) {}

    public function index(Request $request): View
    {
        $search = addcslashes(trim((string) $request->input('q')), '%_\\');
        $status = $request->input('status');

        $users = User::query()->with('studyProgram')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%")
                ->orWhere('lecturer_number', 'like', "%{$search}%")))
            ->when(Role::tryFrom((string) $request->input('role')), fn ($q, Role $role) => $q->where('role', $role->value))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => $this->roleOptions()]);
    }

    public function create(): View
    {
        return $this->form(new User);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User(Arr::only($data, self::PROFILE_FIELDS));
        $user->role = Role::from($data['role']);   // ditetapkan eksplisit, bukan mass assignment
        $user->is_active = true;
        $user->save();

        $this->log->record($request->user(), 'user.created', $user, ['role' => $user->role->value]);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return $this->form($user);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = Arr::only($request->validated(), self::PROFILE_FIELDS);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $this->log->record($request->user(), 'user.updated', $user, ['fields' => $this->log->changedFields($user)]);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    /** Akun tidak pernah dihapus; hanya dinonaktifkan atau diaktifkan kembali. */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->is_active && $user->hasRole(Role::Lecturer)
            && $user->taughtCourses()->where('is_active', true)->exists()) {
            return back()->with('error', 'Dosen masih mengampu mata kuliah aktif. Arsipkan atau pindahkan mata kuliahnya terlebih dahulu.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $this->log->record($request->user(), $user->is_active ? 'user.activated' : 'user.deactivated', $user);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }

    private function form(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->roleOptions(),
            'programs' => StudyProgram::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    private function roleOptions(): array
    {
        return collect(Role::cases())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all();
    }
}
