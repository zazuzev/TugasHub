<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_and_manage_rules(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);
        $published = Assignment::factory()->published()->create(['course_id' => $course->id]);
        $draft = Assignment::factory()->create(['course_id' => $course->id]);
        $owner = $course->lecturer;

        $this->assertTrue($owner->can('view', $draft));
        $this->assertTrue($owner->can('manage', $draft));
        $this->assertTrue($student->can('view', $published));
        $this->assertFalse($student->can('view', $draft));
        $this->assertFalse($student->can('manage', $published));

        $this->assertFalse(User::factory()->lecturer()->create()->can('view', $published));
        $this->assertFalse(User::factory()->lecturer()->create()->can('manage', $published));
        $this->assertFalse(User::factory()->student()->create()->can('view', $published));
        $this->assertFalse(User::factory()->admin()->create()->can('view', $published));
        $this->assertFalse(User::factory()->admin()->create()->can('manage', $published));
    }

    public function test_manage_follows_current_course_lecturer_not_original_creator(): void
    {
        $course = Course::factory()->create();
        $assignment = Assignment::factory()->create(['course_id' => $course->id]);
        $newLecturer = User::factory()->lecturer()->create();
        $oldLecturer = $course->lecturer;

        $course->update(['lecturer_id' => $newLecturer->id]);

        $this->assertTrue($newLecturer->can('manage', $assignment->fresh()));
        $this->assertFalse($oldLecturer->can('manage', $assignment->fresh()));
    }

    public function test_visibility_scope_matches_status_rules(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);
        Assignment::factory()->published()->create(['course_id' => $course->id]);
        Assignment::factory()->create(['course_id' => $course->id, 'status' => AssignmentStatus::Archived]);

        $this->assertSame(1, Assignment::visibleToStudent($student)->count());
        $this->assertSame(0, Assignment::visibleToStudent(User::factory()->student()->create())->count());
    }
}
