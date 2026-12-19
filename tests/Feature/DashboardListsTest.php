<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardListsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_dashboard_lists_real_data_only(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $course->students()->attach($student->id);
        $make = fn (array $a = []) => Assignment::factory()->published()->create(array_merge(['course_id' => $course->id], $a));

        $soon = $make(['title' => 'Dekat', 'deadline' => now()->addDay()]);
        $later = $make(['title' => 'Nanti', 'deadline' => now()->addDays(5)]);
        $done = $make(['title' => 'Sudah Kirim', 'deadline' => now()->addDays(2)]);
        $late = $make(['title' => 'Terlewat', 'deadline' => now()->subDay()]);
        $make(['title' => 'Draf Disembunyikan', 'status' => AssignmentStatus::Draft]);
        Assignment::factory()->published()->create(['title' => 'Kuliah Lain']);
        $sub = Submission::factory()->create(['assignment_id' => $done->id, 'student_id' => $student->id]);

        $response = $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $response->assertViewHas('deadlines', fn ($c) => $c->pluck('title')->all() === ['Dekat', 'Nanti']);
        $response->assertViewHas('overdue', fn ($c) => $c->pluck('title')->all() === ['Terlewat']);
        $response->assertViewHas('recent', fn ($c) => $c->pluck('id')->all() === [$sub->id]);
        $response->assertViewHas('stats', ['courses' => 1, 'pending' => 3, 'submitted' => 1, 'graded' => 0]);
        $response->assertDontSee('akan tampil di sini setelah fitur')->assertDontSee('Draf Disembunyikan')->assertDontSee('Kuliah Lain');
    }

    public function test_student_lists_are_limited_to_five_and_ordered(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $course->students()->attach($student->id);
        foreach (range(1, 7) as $i) {
            Assignment::factory()->published()->create(['course_id' => $course->id, 'title' => "T{$i}", 'deadline' => now()->addDays($i)]);
        }

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertViewHas('deadlines', fn ($c) => $c->pluck('title')->all() === ['T1', 'T2', 'T3', 'T4', 'T5']);
    }

    public function test_student_empty_states(): void
    {
        $this->actingAs(User::factory()->student()->create())->get(route('student.dashboard'))
            ->assertOk()->assertSee('Tidak ada tugas yang menunggu')->assertSee('Tidak ada tugas yang terlewat')->assertSee('belum mengumpulkan tugas apa pun');
    }

    public function test_lecturer_dashboard_lists_own_assignments_and_submissions(): void
    {
        $course = Course::factory()->create();
        $lecturer = $course->lecturer;
        $students = User::factory()->student()->count(3)->create();
        $course->students()->attach($students->pluck('id'));
        $mine = Assignment::factory()->published()->create(['course_id' => $course->id, 'title' => 'Tugas Saya']);
        $draft = Assignment::factory()->create(['course_id' => $course->id, 'title' => 'Draf Saya']);
        Assignment::factory()->published()->create(['title' => 'Tugas Dosen Lain']);
        $s1 = Submission::factory()->create(['assignment_id' => $mine->id, 'student_id' => $students[0]->id]);
        $s2 = Submission::factory()->graded()->create(['assignment_id' => $mine->id, 'student_id' => $students[1]->id, 'submitted_at' => now()->subHour()]);
        Submission::factory()->create();   // dosen lain

        $response = $this->actingAs($lecturer)->get(route('lecturer.dashboard'))->assertOk();

        $response->assertViewHas('recentAssignments', function ($c) use ($mine, $draft) {
            return $c->pluck('id')->all() === [$draft->id, $mine->id]
                && $c->firstWhere('id', $mine->id)->submissions_count === 2
                && $c->firstWhere('id', $mine->id)->course->students_count === 3;
        });
        $response->assertViewHas('recentSubmissions', fn ($c) => $c->pluck('id')->all() === [$s1->id, $s2->id]);
        $response->assertSee('Terkumpul 2/3')->assertDontSee('Tugas Dosen Lain')->assertDontSee('akan tampil di sini setelah fitur');
    }

    public function test_lecturer_empty_states(): void
    {
        $this->actingAs(User::factory()->lecturer()->create())->get(route('lecturer.dashboard'))
            ->assertOk()->assertSee('belum membuat tugas')->assertSee('Belum ada pengumpulan masuk');
    }
}
