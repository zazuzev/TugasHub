<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(User $lecturer, array $override = []): array
    {
        return array_merge([
            'course_code' => 'IF101', 'course_name' => 'Algoritma', 'lecturer_id' => $lecturer->id,
            'semester' => 'Ganjil', 'academic_year' => '2026/2027',
        ], $override);
    }

    public function test_admin_creates_course_with_lecturer(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($lecturer))
            ->assertRedirect(route('admin.courses.index'));

        $course = Course::where('course_code', 'IF101')->firstOrFail();
        $this->assertTrue($course->is_active);
        $this->assertSame($lecturer->id, $course->lecturer_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'course.created', 'subject_id' => $course->id]);
    }

    public function test_lecturer_must_be_an_active_lecturer(): void
    {
        $student = User::factory()->student()->create();
        $inactive = User::factory()->lecturer()->inactive()->create();

        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($student))
            ->assertSessionHasErrors('lecturer_id');
        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($inactive))
            ->assertSessionHasErrors('lecturer_id');
        $this->assertSame(0, Course::count());
    }

    public function test_course_uniqueness_is_per_code_semester_and_year(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        Course::factory()->create(['course_code' => 'IF101', 'semester' => 'Ganjil', 'academic_year' => '2026/2027']);

        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($lecturer))
            ->assertSessionHasErrors('course_code');
        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($lecturer, ['academic_year' => '2027/2028']))
            ->assertSessionHasNoErrors();
    }

    public function test_academic_year_and_semester_are_validated(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        foreach (['2026/2028', '2026-2027', 'abc'] as $year) {
            $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($lecturer, ['academic_year' => $year]))
                ->assertSessionHasErrors('academic_year');
        }
        $this->actingAs($this->admin)->post(route('admin.courses.store'), $this->payload($lecturer, ['semester' => 'Libur']))
            ->assertSessionHasErrors('semester');
    }

    public function test_admin_can_change_lecturer(): void
    {
        $course = Course::factory()->create();
        $new = User::factory()->lecturer()->create();

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), $this->payload($new, [
            'course_code' => $course->course_code, 'course_name' => $course->course_name,
        ]))->assertRedirect(route('admin.courses.index'));

        $this->assertSame($new->id, $course->refresh()->lecturer_id);
    }

    public function test_archived_course_with_inactive_lecturer_can_still_be_edited(): void
    {
        $course = Course::factory()->create(['is_active' => false]);
        $course->lecturer->forceFill(['is_active' => false])->save();

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), $this->payload($course->lecturer, [
            'course_code' => $course->course_code, 'course_name' => 'Nama Baru',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $course->refresh()->course_name);
    }

    public function test_archive_and_restore_keep_academic_history(): void
    {
        $course = Course::factory()->create();
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin)->patch(route('admin.courses.status', $course))->assertSessionHas('success');
        $this->assertFalse($course->refresh()->is_active);
        $this->assertNotNull($assignment->fresh());
        $this->assertDatabaseHas('activity_logs', ['action' => 'course.archived']);

        $this->actingAs($this->admin)->patch(route('admin.courses.status', $course));
        $this->assertTrue($course->refresh()->is_active);
    }

    public function test_courses_cannot_be_deleted_via_http(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->delete('/admin/courses/'.$course->id)->assertStatus(405);
        $this->assertNotNull($course->fresh());
    }
}
