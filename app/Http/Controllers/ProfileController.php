<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Profil dasar untuk mahasiswa dan dosen (rute dibatasi middleware role). Data akun hanya dibaca. */
class ProfileController extends Controller
{
    public function __construct(private ActivityLogger $log) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load('studyProgram.faculty');

        return view('profile.show', [
            'user' => $user,
            'passwordRoute' => route($user->role->value.'.profile.password'),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),   // di-hash oleh cast 'hashed'
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();
        $this->log->record($user, 'user.password_changed', $user);   // tanpa data password

        return redirect()->route($user->role->value.'.profile.show')->with('success', 'Password berhasil diganti.');
    }
}
