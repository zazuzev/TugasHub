<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_enrolls_students_without_duplicates(): void
    {
        $course = Course::factory()->create();
        [$a, $b] = User::factory()->student()->count(2)->create();

        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), ['student_ids' => [$a->id, $b->id, $a->id]])
            ->assertSessionHas('success');
        $this->assertSame(2, $course->students()->count());

        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), ['student_ids' => [$a->id]])
            ->assertSessionHas('success');
        $this->assertSame(2, $course->students()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'enrollment.added', 'subject_id' => $course->id]);
    }

    public function test_only_active_students_can_be_enrolled(): void
    {
        $course = Course::factory()->create();
        $inactive = User::factory()->student()->inactive()->create();
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), ['student_ids' => [$inactive->id]])
            ->assertSessionHasErrors('student_ids.0');
        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), ['student_ids' => [$lecturer->id]])
            ->assertSessionHasErrors('student_ids.0');
        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), [])
            ->assertSessionHasErrors('student_ids');
        $this->assertSame(0, $course->students()->count());
    }

    public function test_archived_course_rejects_new_members(): void
    {
        $course = Course::factory()->create(['is_active' => false]);
        $student = User::factory()->student()->create();

        $this->actingAs($this->admin)->post(route('admin.enrollments.store', $course), ['student_ids' => [$student->id]])
            ->assertSessionHas('error');
        $this->assertSame(0, $course->students()->count());
    }

    public function test_member_without_history_can_be_removed(): void
    {
        $course = Course::factory()->create();
        $other = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);
        $other->students()->attach($student->id);

        $this->actingAs($this->admin)->delete(route('admin.enrollments.destroy', [$course, $student]))
            ->assertSessionHas('success');

        $this->assertSame(0, $course->students()->count());
        $this->assertSame(1, $other->students()->count());
    }

    public function test_member_with_submission_history_cannot_be_removed(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);
        Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $student->id]);

        $this->actingAs($this->admin)->delete(route('admin.enrollments.destroy', [$course, $student]))
            ->assertSessionHas('error');
        $this->assertSame(1, $course->students()->count());
    }

    public function test_removing_non_member_returns_404(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($this->admin)->delete(route('admin.enrollments.destroy', [$course, $student]))->assertNotFound();
    }

    public function test_enrollment_page_lists_candidates_and_supports_search(): void
    {
        $course = Course::factory()->create();
        User::factory()->student()->create(['name' => 'Calon Satu']);
        User::factory()->student()->create(['name' => 'Calon Dua']);

        $this->actingAs($this->admin)->get(route('admin.enrollments.show', $course))
            ->assertOk()->assertSee('Calon Satu')->assertSee('Calon Dua');
        $this->actingAs($this->admin)->get(route('admin.enrollments.show', [$course, 'q' => 'Satu']))
            ->assertSee('Calon Satu')->assertDontSee('Calon Dua');
    }
}
