<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_tables_exist(): void
    {
        foreach (['faculties', 'study_programs', 'users', 'courses', 'course_members',
            'assignments', 'submissions', 'notifications', 'activity_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada");
        }

        $this->assertTrue(Schema::hasColumns('users', [
            'study_program_id', 'role', 'student_number', 'lecturer_number', 'is_active',
        ]));
    }

    public function test_relationships_work(): void
    {
        $program = StudyProgram::factory()->create();
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create(['study_program_id' => $program->id]);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $course->students()->attach($student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);
        $submission = Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $student->id]);

        $this->assertInstanceOf(Faculty::class, $program->faculty);
        $this->assertTrue($student->studyProgram->is($program));
        $this->assertTrue($course->lecturer->is($lecturer));
        $this->assertTrue($lecturer->taughtCourses->first()->is($course));
        $this->assertTrue($student->enrolledCourses->first()->is($course));
        $this->assertTrue($course->students->first()->is($student));
        $this->assertTrue($assignment->submissions->first()->is($submission));
        $this->assertTrue($submission->student->is($student));
        $this->assertSame($lecturer->id, $assignment->lecturer_id);
        $this->assertSame(1, $student->submissions()->count());
    }

    public function test_assignment_defaults_and_casts(): void
    {
        $assignment = Assignment::factory()->create()->refresh();

        $this->assertSame(AssignmentStatus::Draft, $assignment->status);
        $this->assertSame(10240, $assignment->max_file_size_kb);
        $this->assertSame(Assignment::DEFAULT_EXTENSIONS, $assignment->allowed_extensions);
        $this->assertTrue($assignment->allow_resubmission);
    }

    public function test_duplicate_enrollment_is_rejected(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);

        $this->expectException(QueryException::class);
        $course->students()->attach($student->id);
    }

    public function test_one_submission_per_student_per_assignment(): void
    {
        $assignment = Assignment::factory()->published()->create();
        $student = User::factory()->student()->create();
        Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $student->id]);

        $this->expectException(QueryException::class);
        Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $student->id]);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'sama@example.test']);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => 'sama@example.test']);
    }

    public function test_invalid_role_is_rejected_by_database(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'name' => 'X', 'email' => 'x@example.test', 'password' => 'x', 'role' => 'hacker',
        ]);
    }

    public function test_role_and_active_flag_are_not_mass_assignable(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.test', 'role' => 'admin', 'is_active' => false]);

        $this->assertNotSame(Role::Admin, $user->role);
        $this->assertNull($user->is_active);
    }

    public function test_notification_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create(['title' => 'Uji', 'message' => 'Pesan', 'type' => 'test']);

        $this->assertSame(1, $user->notifications()->whereNull('read_at')->count());
    }
}
