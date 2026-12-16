<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pemakaian di route: EnsureUserHasRole::class.':student' (boleh lebih dari satu role). */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Akun yang dinonaktifkan saat sedang login langsung dikeluarkan.
        if (! $user->is_active) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun tidak dapat digunakan. Hubungi admin kampus.']);
        }

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);
        abort_unless($user->hasRole(...$allowed), 403);

        return $next($request);
    }
}
