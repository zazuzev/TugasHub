<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Deteksi N+1: jumlah query halaman tidak boleh bertambah ketika jumlah baris bertambah. */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $student;

    private Assignment $first;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->course = Course::factory()->create();
        $this->student = User::factory()->student()->create();
        $this->admin = User::factory()->admin()->create();
        $this->course->students()->attach($this->student->id);
        $this->first = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
        Submission::factory()->create(['assignment_id' => $this->first->id, 'student_id' => $this->student->id]);
    }

    private function grow(int $rows): void
    {
        for ($i = 0; $i < $rows; $i++) {
            $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
            Assignment::factory()->published()->create(['course_id' => $this->course->id]);   // belum dikumpulkan
            Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id]);
            $classmate = User::factory()->student()->create();
            $this->course->students()->attach($classmate->id);
            Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $classmate->id]);
            app(NotificationService::class)->notify([$this->student], 'x', "Judul {$i}", 'Pesan', $assignment);
            Course::factory()->create();
        }
    }

    private function pages(): array
    {
        $lecturer = $this->course->lecturer;

        return [
            'student.dashboard' => [$this->student, route('student.dashboard')],
            'student.assignments' => [$this->student, route('student.assignments.index', ['filter' => 'all'])],
            'student.submissions' => [$this->student, route('student.submissions.index')],
            'student.notifications' => [$this->student, route('student.notifications.index')],
            'student.course' => [$this->student, route('student.courses.show', $this->course)],
            'lecturer.dashboard' => [$lecturer, route('lecturer.dashboard')],
            'lecturer.assignments' => [$lecturer, route('lecturer.assignments.index')],
            'lecturer.roster' => [$lecturer, route('lecturer.assignments.submissions', $this->first)],
            'lecturer.course' => [$lecturer, route('lecturer.courses.show', $this->course)],
            'admin.users' => [$this->admin, route('admin.users.index')],
            'admin.courses' => [$this->admin, route('admin.courses.index')],
            'admin.enrollments' => [$this->admin, route('admin.enrollments.index')],
            'admin.enrollment' => [$this->admin, route('admin.enrollments.show', $this->course)],
        ];
    }

    private function measure(): array
    {
        $result = [];
        foreach ($this->pages() as $name => [$user, $url]) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->get($url)->assertOk();
            $result[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $result;
    }

    public function test_page_query_counts_do_not_grow_with_row_count(): void
    {
        $this->grow(2);
        $small = $this->measure();

        $this->grow(8);
        $large = $this->measure();

        foreach ($small as $name => $count) {
            $this->assertSame($count, $large[$name], "Kemungkinan N+1 pada halaman {$name}: {$count} -> {$large[$name]} query");
        }
    }
}
