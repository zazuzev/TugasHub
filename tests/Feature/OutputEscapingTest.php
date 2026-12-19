<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Submission;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data berisi HTML tidak boleh dieksekusi di halaman mana pun. */
class OutputEscapingTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<script>alert("x")</script>';

    private function assertEscaped($response): void
    {
        $response->assertOk()->assertDontSee(self::XSS, false)->assertSee(e(self::XSS), false);
    }

    public function test_all_user_controlled_text_is_escaped(): void
    {
        $this->withoutVite();
        $x = self::XSS;

        $lecturer = User::factory()->lecturer()->create(['name' => $x]);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'course_name' => $x, 'description' => $x]);
        $student = User::factory()->student()->create(['name' => $x]);
        $course->students()->attach($student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id, 'title' => $x, 'description' => $x]);
        $submission = Submission::factory()->graded()->create([
            'assignment_id' => $assignment->id, 'student_id' => $student->id, 'original_filename' => $x, 'feedback' => $x,
        ]);
        Faculty::factory()->create(['name' => $x]);
        app(NotificationService::class)->notify([$student], 'x', $x, $x, $assignment, $submission);
        app(\App\Services\GradingService::class)->save($lecturer, $submission, 70.0, $x, false);
        $admin = User::factory()->admin()->create();

        $pages = [
            [$admin, route('admin.users.index')], [$admin, route('admin.faculties.index')], [$admin, route('admin.courses.index')],
            [$admin, route('admin.enrollments.show', $course)],
            [$lecturer, route('lecturer.assignments.index')], [$lecturer, route('lecturer.assignments.submissions', $assignment)],
            [$lecturer, route('lecturer.submissions.grade', $submission)], [$lecturer, route('lecturer.courses.show', $course)],
            [$lecturer, route('lecturer.dashboard')],
            [$student, route('student.assignments.index')], [$student, route('student.assignments.show', $assignment)],
            [$student, route('student.submissions.index')], [$student, route('student.submissions.show', $submission)],
            [$student, route('student.notifications.index')], [$student, route('student.courses.show', $course)],
            [$student, route('student.profile.show')], [$student, route('student.dashboard')],
        ];

        foreach ($pages as [$user, $url]) {
            $this->assertEscaped($this->actingAs($user)->get($url));
        }
    }
}
