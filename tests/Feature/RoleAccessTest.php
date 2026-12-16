<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function roles(): array
    {
        return [[Role::Student], [Role::Lecturer], [Role::Admin]];
    }

    #[DataProvider('roles')]
    public function test_role_can_only_open_its_own_dashboard(Role $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        foreach (Role::cases() as $target) {
            $response = $this->actingAs($user)->get(route($target->dashboardRoute()));
            $target === $role ? $response->assertOk() : $response->assertForbidden();
        }
    }

    public function test_deactivated_user_with_active_session_is_logged_out(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
