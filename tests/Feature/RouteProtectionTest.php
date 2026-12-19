<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Pagar struktural: setiap rute baru otomatis diperiksa agar tidak lupa diberi proteksi. */
class RouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLIC_URIS = ['/', 'login', 'status', 'up'];

    /** @return LaravelRoute[] */
    private function appRoutes(): array
    {
        return array_filter(Route::getRoutes()->getRoutes(), fn (LaravelRoute $r) => ! in_array($r->uri(), self::PUBLIC_URIS, true));
    }

    private function middleware(LaravelRoute $route): array
    {
        return array_filter($route->gatherMiddleware(), 'is_string');
    }

    public function test_every_non_public_route_requires_authentication(): void
    {
        foreach ($this->appRoutes() as $route) {
            $this->assertContains('auth', $this->middleware($route), 'Rute tanpa auth: '.$route->uri());
        }
    }

    public function test_role_prefixed_routes_require_the_matching_role(): void
    {
        $seen = 0;
        foreach ($this->appRoutes() as $route) {
            $prefix = explode('/', $route->uri())[0];
            if (in_array($prefix, ['student', 'lecturer', 'admin'], true)) {
                $this->assertContains(EnsureUserHasRole::class.':'.$prefix, $this->middleware($route), 'Rute salah role: '.$route->uri());
                $seen++;
            }
        }
        $this->assertGreaterThan(30, $seen);

        $download = collect($this->appRoutes())->first(fn ($r) => $r->getName() === 'submissions.download');
        $this->assertContains(EnsureUserHasRole::class.':student,lecturer', $this->middleware($download));
    }

    public function test_get_pages_without_parameters_follow_the_role_matrix(): void
    {
        $this->withoutVite();
        $pages = collect($this->appRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && $r->parameterNames() === [])
            ->map(fn ($r) => [$r->uri(), explode('/', $r->uri())[0]])
            ->filter(fn ($p) => in_array($p[1], ['student', 'lecturer', 'admin'], true))
            ->values();
        $this->assertGreaterThan(10, $pages->count());

        foreach ($pages as [$uri]) {   // tamu lebih dulu, sebelum actingAs()
            $this->get('/'.$uri)->assertRedirect(route('login'));
        }

        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach ($pages as [$uri, $owner]) {
                $response = $this->actingAs($user)->get('/'.$uri);
                $owner === $role->value ? $response->assertOk() : $response->assertForbidden();
            }
        }
    }
}
