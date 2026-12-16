<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_dashboard_counts_only_own_enrolled_published_work(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $course = Course::factory()->create();
        $course->students()->attach([$student->id, $other->id]);

        $done = Assignment::factory()->published()->create(['course_id' => $course->id]);
        Assignment::factory()->published()->create(['course_id' => $course->id]);
        Assignment::factory()->create(['course_id' => $course->id]); // draft: tidak dihitung
        Assignment::factory()->published()->create(); // mata kuliah lain: tidak dihitung

        Submission::factory()->graded()->create(['assignment_id' => $done->id, 'student_id' => $student->id]);
        Submission::factory()->create(['assignment_id' => $done->id, 'student_id' => $other->id]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', ['courses' => 1, 'pending' => 1, 'submitted' => 1, 'graded' => 1]);
    }

    public function test_lecturer_dashboard_counts_only_own_courses(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);
        Submission::factory()->graded()->create(['assignment_id' => $assignment->id]);
        Submission::factory()->create(['assignment_id' => $assignment->id]);
        Submission::factory()->create(); // dosen lain: tidak dihitung

        $this->actingAs($lecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', ['courses' => 1, 'active_assignments' => 1, 'submissions' => 2, 'ungraded' => 1]);
    }

    public function test_admin_dashboard_counts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->student()->count(2)->create();
        User::factory()->lecturer()->inactive()->create();
        StudyProgram::factory()->create();
        Course::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [
                'students' => 2, 'lecturers' => 2, 'inactive' => 1,
                'faculties' => Faculty::count(), 'study_programs' => 1, 'courses' => 1,
            ]);
    }
}
