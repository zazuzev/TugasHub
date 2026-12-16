<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function adminRoutes(): array
    {
        return [
            ['admin.users.index'], ['admin.users.create'],
            ['admin.faculties.index'], ['admin.faculties.create'],
            ['admin.study-programs.index'], ['admin.study-programs.create'],
            ['admin.courses.index'], ['admin.courses.create'],
            ['admin.enrollments.index'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_only_admin_can_open_admin_pages(string $name): void
    {
        $this->get(route($name))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->student()->create())->get(route($name))->assertForbidden();
        $this->actingAs(User::factory()->lecturer()->create())->get(route($name))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route($name))->assertOk();
    }

    public function test_non_admin_cannot_change_data(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create();
        $faculty = Faculty::factory()->create();

        $this->actingAs($lecturer)->post(route('admin.faculties.store'), ['name' => 'X', 'code' => 'X1'])->assertForbidden();
        $this->actingAs($lecturer)->patch(route('admin.users.status', $student))->assertForbidden();
        $this->actingAs($student)->delete(route('admin.faculties.destroy', $faculty))->assertForbidden();

        $this->assertSame(1, Faculty::count());
        $this->assertTrue($student->refresh()->is_active);
    }

    public function test_sidebar_menu_depends_on_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertSee('Pengguna')->assertSee('Pendaftaran');
        $this->actingAs(User::factory()->lecturer()->create())->get(route('lecturer.dashboard'))
            ->assertSee('Mata Kuliah')->assertDontSee('Pengguna');
    }
}
