<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoursePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_lecturer_sees_only_own_courses(): void
    {
        $mine = Course::factory()->create(['course_name' => 'Kuliah Saya']);
        Course::factory()->create(['course_name' => 'Kuliah Orang Lain']);

        $this->actingAs($mine->lecturer)->get(route('lecturer.courses.index'))
            ->assertOk()->assertSee('Kuliah Saya')->assertDontSee('Kuliah Orang Lain');
    }

    public function test_lecturer_cannot_open_another_lecturers_course(): void
    {
        $course = Course::factory()->create();
        $other = User::factory()->lecturer()->create();

        $this->actingAs($other)->get(route('lecturer.courses.show', $course))->assertForbidden();
    }

    public function test_lecturer_sees_enrolled_students(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create(['name' => 'Peserta Terdaftar']);
        $course->students()->attach($student->id);
        User::factory()->student()->create(['name' => 'Bukan Peserta']);

        $this->actingAs($course->lecturer)->get(route('lecturer.courses.show', $course))
            ->assertOk()->assertSee('Peserta Terdaftar')->assertDontSee('Bukan Peserta');
    }

    public function test_student_sees_only_enrolled_courses(): void
    {
        $student = User::factory()->student()->create();
        $mine = Course::factory()->create(['course_name' => 'Kuliah Saya']);
        Course::factory()->create(['course_name' => 'Kuliah Lain']);
        $mine->students()->attach($student->id);

        $this->actingAs($student)->get(route('student.courses.index'))
            ->assertOk()->assertSee('Kuliah Saya')->assertDontSee('Kuliah Lain');
    }

    public function test_student_cannot_open_course_without_enrollment(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->student()->create())->get(route('student.courses.show', $course))->assertForbidden();
    }

    public function test_student_detail_hides_classmates(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $classmate = User::factory()->student()->create(['name' => 'Teman Sekelas']);
        $course->students()->attach([$student->id, $classmate->id]);

        $this->actingAs($student)->get(route('student.courses.show', $course))
            ->assertOk()->assertSee($course->course_name)->assertDontSee('Teman Sekelas');
    }

    public function test_roles_cannot_use_other_roles_course_pages(): void
    {
        $course = Course::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('lecturer.courses.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('student.courses.show', $course))->assertForbidden();
        $this->actingAs($course->lecturer)->get(route('student.courses.index'))->assertForbidden();
    }
}
