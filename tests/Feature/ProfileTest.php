<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'password-lama-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function users(): array
    {
        return [
            'student' => User::factory()->student()->create(['password' => self::OLD, 'study_program_id' => StudyProgram::factory()->create(['name' => 'Informatika'])->id]),
            'lecturer' => User::factory()->lecturer()->create(['password' => self::OLD]),
        ];
    }

    private function change(User $user, array $data = [])
    {
        return $this->actingAs($user)->put(route($user->role->value.'.profile.password'), array_merge([
            'current_password' => self::OLD, 'password' => 'password-baru-456', 'password_confirmation' => 'password-baru-456',
        ], $data));
    }

    public function test_student_and_lecturer_see_read_only_profile(): void
    {
        foreach ($this->users() as $role => $user) {
            $this->actingAs($user)->get(route("{$role}.profile.show"))
                ->assertOk()->assertSee($user->name)->assertSee($user->email)->assertSee($user->student_number ?? $user->lecturer_number)
                ->assertSee('Ganti password')->assertDontSee('name="role"', false)->assertDontSee('name="email"', false);
        }
    }

    public function test_password_can_be_changed_with_the_current_password(): void
    {
        foreach ($this->users() as $user) {
            $this->change($user)->assertSessionHasNoErrors()->assertRedirect(route($user->role->value.'.profile.show'));

            $user->refresh();
            $this->assertTrue(Hash::check('password-baru-456', $user->password));
            $this->assertFalse(Hash::check(self::OLD, $user->password));
            $this->assertAuthenticatedAs($user);
        }

        $log = ActivityLog::where('action', 'user.password_changed')->firstOrFail();
        $this->assertNull($log->metadata);
        $this->assertStringNotContainsString('password-baru', json_encode($log->toArray()));
    }

    public function test_wrong_or_missing_current_password_is_rejected(): void
    {
        $user = $this->users()['student'];

        $this->change($user, ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->change($user, ['current_password' => ''])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check(self::OLD, $user->refresh()->password));
    }

    public function test_weak_or_mismatched_new_passwords_are_rejected(): void
    {
        $user = $this->users()['student'];   // maksimal 5 request per menit pada endpoint ini

        $this->change($user, ['password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->change($user, ['password_confirmation' => 'tidak-sama'])->assertSessionHasErrors('password');
        $this->change($user, ['password' => self::OLD, 'password_confirmation' => self::OLD])->assertSessionHasErrors('password');
        $this->change($user, ['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $user->refresh()->password));
    }

    public function test_profile_cannot_change_role_status_or_identity_fields(): void
    {
        $user = $this->users()['student'];
        $before = $user->only(['name', 'email', 'role', 'is_active', 'student_number', 'lecturer_number', 'study_program_id']);

        $this->change($user, [
            'role' => 'admin', 'is_active' => 0, 'name' => 'Nama Baru', 'email' => 'baru@example.test',
            'student_number' => '999', 'lecturer_number' => '888', 'study_program_id' => 999,
        ])->assertSessionHasNoErrors();

        $after = $user->refresh()->only(['name', 'email', 'role', 'is_active', 'student_number', 'lecturer_number', 'study_program_id']);
        $this->assertEquals($before, $after);
        $this->assertSame(Role::Student, $user->role);
    }

    public function test_only_students_and_lecturers_use_their_own_profile_routes(): void
    {
        $this->get(route('student.profile.show'))->assertRedirect(route('login'));

        $admin = User::factory()->admin()->create();
        ['student' => $student, 'lecturer' => $lecturer] = $this->users();

        $this->actingAs($admin)->get(route('student.profile.show'))->assertForbidden();
        $this->actingAs($admin)->get(route('lecturer.profile.show'))->assertForbidden();
        $this->actingAs($lecturer)->get(route('student.profile.show'))->assertForbidden();
        $this->actingAs($student)->put(route('lecturer.profile.password'), ['password' => 'x'])->assertForbidden();
    }

    public function test_header_links_to_profile_and_notifications_for_students(): void
    {
        ['student' => $student, 'lecturer' => $lecturer] = $this->users();

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertSee(route('student.profile.show'))->assertSee(route('student.notifications.index'));
        $this->actingAs($lecturer)->get(route('lecturer.dashboard'))
            ->assertSee(route('lecturer.profile.show'))->assertDontSee(route('student.notifications.index'));
    }
}
