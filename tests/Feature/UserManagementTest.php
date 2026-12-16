<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'role' => 'student', 'name' => 'Budi', 'email' => 'budi@example.test',
            'password' => 'kata-sandi-123', 'student_number' => '2026001',
        ], $override);
    }

    public function test_admin_creates_student_with_explicit_role_and_hashed_password(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertSame(Role::Student, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotSame('kata-sandi-123', $user->password);
        $this->assertTrue(Hash::check('kata-sandi-123', $user->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.created', 'subject_id' => $user->id]);
    }

    public function test_is_active_cannot_be_mass_assigned_on_create(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload(['is_active' => false]));

        $this->assertTrue(User::where('email', 'budi@example.test')->firstOrFail()->is_active);
    }

    public function test_identity_numbers_follow_role(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload(['student_number' => '']))
            ->assertSessionHasErrors('student_number');

        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload([
            'role' => 'lecturer', 'email' => 'd@example.test', 'student_number' => '123',
        ]))->assertSessionHasErrors(['student_number', 'lecturer_number']);

        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload([
            'role' => 'admin', 'email' => 'a@example.test', 'student_number' => null,
        ]))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload(['role' => 'hacker']))
            ->assertSessionHasErrors('role');
    }

    public function test_email_and_number_must_be_unique(): void
    {
        User::factory()->student()->create(['email' => 'budi@example.test', 'student_number' => '2026001']);

        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload())
            ->assertSessionHasErrors(['email', 'student_number']);
    }

    public function test_password_is_required_on_create_and_validated(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload(['password' => '']))
            ->assertSessionHasErrors('password');
        $this->actingAs($this->admin)->post(route('admin.users.store'), $this->payload(['password' => 'pendek']))
            ->assertSessionHasErrors('password');
    }

    public function test_update_cannot_change_role_or_active_flag(): void
    {
        $student = User::factory()->student()->create();
        $base = ['name' => 'Baru', 'email' => $student->email, 'student_number' => $student->student_number];

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), $base + ['role' => 'admin'])
            ->assertSessionHasErrors('role');
        $this->assertSame(Role::Student, $student->refresh()->role);

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), $base + ['is_active' => 0])
            ->assertRedirect(route('admin.users.index'));
        $student->refresh();
        $this->assertTrue($student->is_active);
        $this->assertSame('Baru', $student->name);
    }

    public function test_blank_password_keeps_hash_and_filled_password_changes_it(): void
    {
        $student = User::factory()->student()->create(['password' => 'lama-123456']);
        $base = ['name' => $student->name, 'email' => $student->email, 'student_number' => $student->student_number];

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), $base + ['password' => ''])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('lama-123456', $student->refresh()->password));

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), $base + ['password' => 'baru-123456']);
        $this->assertTrue(Hash::check('baru-123456', $student->refresh()->password));
    }

    public function test_deactivated_account_cannot_log_in_and_can_be_reactivated(): void
    {
        $student = User::factory()->student()->create(['password' => 'rahasia-123456']);

        $this->actingAs($this->admin)->patch(route('admin.users.status', $student))->assertSessionHas('success');
        $this->assertFalse($student->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deactivated', 'subject_id' => $student->id]);

        auth()->logout();
        $this->post('/login', ['email' => $student->email, 'password' => 'rahasia-123456']);
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.users.status', $student));
        $this->assertTrue($student->refresh()->is_active);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.status', $this->admin))->assertSessionHas('error');

        $this->assertTrue($this->admin->refresh()->is_active);
    }

    public function test_lecturer_with_active_course_cannot_be_deactivated(): void
    {
        $course = Course::factory()->create();
        $lecturer = $course->lecturer;

        $this->actingAs($this->admin)->patch(route('admin.users.status', $lecturer))->assertSessionHas('error');
        $this->assertTrue($lecturer->refresh()->is_active);

        $course->update(['is_active' => false]);
        $this->actingAs($this->admin)->patch(route('admin.users.status', $lecturer))->assertSessionHas('success');
        $this->assertFalse($lecturer->refresh()->is_active);
    }

    public function test_users_are_never_deleted_via_http(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($this->admin)->delete('/admin/users/'.$student->id)->assertStatus(405);
        $this->assertNotNull($student->fresh());
    }

    public function test_search_and_filters(): void
    {
        User::factory()->student()->create(['name' => 'Zed Alpha']);
        User::factory()->lecturer()->create(['name' => 'Bima Beta']);

        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'Alpha']))
            ->assertSee('Zed Alpha')->assertDontSee('Bima Beta');
        $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'lecturer']))
            ->assertSee('Bima Beta')->assertDontSee('Zed Alpha');
        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => '%']))
            ->assertSee('Tidak ada pengguna yang cocok');
    }
}
