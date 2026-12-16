<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentStudentTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->student = User::factory()->student()->create();
        $this->course = Course::factory()->create();
        $this->course->students()->attach($this->student->id);
    }

    private function make(array $attributes = [], ?Course $course = null): Assignment
    {
        return Assignment::factory()->published()->create(array_merge(['course_id' => ($course ?? $this->course)->id], $attributes));
    }

    public function test_list_shows_only_visible_assignments(): void
    {
        $this->make(['title' => 'Tugas Tampil']);
        $this->make(['title' => 'Tugas Draf', 'status' => AssignmentStatus::Draft]);
        $this->make(['title' => 'Tugas Arsip', 'status' => AssignmentStatus::Archived]);
        $this->make(['title' => 'Tugas Belum Mulai', 'available_at' => now()->addDay()]);
        $this->make(['title' => 'Tugas Sudah Mulai', 'available_at' => now()->subDay()]);
        $this->make(['title' => 'Tugas Kuliah Lain'], Course::factory()->create());
        $archivedCourse = Course::factory()->create(['is_active' => false]);
        $archivedCourse->students()->attach($this->student->id);
        $this->make(['title' => 'Tugas Kuliah Diarsipkan'], $archivedCourse);

        $this->actingAs($this->student)->get(route('student.assignments.index'))
            ->assertOk()
            ->assertSee('Tugas Tampil')->assertSee('Tugas Sudah Mulai')
            ->assertDontSee('Tugas Draf')->assertDontSee('Tugas Arsip')->assertDontSee('Tugas Belum Mulai')
            ->assertDontSee('Tugas Kuliah Lain')->assertDontSee('Tugas Kuliah Diarsipkan');
    }

    public function test_filters_separate_upcoming_and_past(): void
    {
        $this->make(['title' => 'Tugas Mendatang', 'deadline' => now()->addDays(3)]);
        $this->make(['title' => 'Tugas Lampau', 'deadline' => now()->subDays(3)]);

        $this->actingAs($this->student)->get(route('student.assignments.index'))
            ->assertSee('Tugas Mendatang')->assertDontSee('Tugas Lampau');
        $this->actingAs($this->student)->get(route('student.assignments.index', ['filter' => 'past']))
            ->assertSee('Tugas Lampau')->assertDontSee('Tugas Mendatang');
        $this->actingAs($this->student)->get(route('student.assignments.index', ['filter' => 'all']))
            ->assertSee('Tugas Mendatang')->assertSee('Tugas Lampau');
    }

    public function test_empty_state_is_shown(): void
    {
        $this->actingAs($this->student)->get(route('student.assignments.index'))
            ->assertOk()->assertSee('Tidak ada tugas pada kategori ini');
    }

    public function test_detail_shows_rules_and_escapes_instructions(): void
    {
        $assignment = $this->make([
            'description' => "Baris satu\n<script>alert(1)</script>",
            'allowed_extensions' => ['pdf', 'zip'], 'max_file_size_kb' => 5120, 'allow_resubmission' => false,
        ]);

        $this->actingAs($this->student)->get(route('student.assignments.show', $assignment))
            ->assertOk()
            ->assertSee($assignment->title)
            ->assertSee('.pdf, .zip')->assertSee('5 MB')->assertSee('Tidak diizinkan')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_detail_is_forbidden_when_not_visible(): void
    {
        $draft = $this->make(['status' => AssignmentStatus::Draft]);
        $archived = $this->make(['status' => AssignmentStatus::Archived]);
        $future = $this->make(['available_at' => now()->addDay()]);
        $foreign = $this->make([], Course::factory()->create());

        foreach ([$draft, $archived, $future, $foreign] as $assignment) {
            $this->actingAs($this->student)->get(route('student.assignments.show', $assignment))->assertForbidden();
        }
    }

    public function test_other_roles_cannot_use_student_routes(): void
    {
        $assignment = $this->make();

        // Tamu diperiksa lebih dulu: actingAs() bertahan sampai akhir test.
        $this->get(route('student.assignments.index'))->assertRedirect(route('login'));

        $this->actingAs($this->course->lecturer)->get(route('student.assignments.show', $assignment))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('student.assignments.index'))->assertForbidden();
    }

    public function test_deadline_change_notice_is_shown(): void
    {
        $assignment = $this->make();
        ActivityLog::create([
            'action' => 'assignment.deadline_changed', 'subject_type' => Assignment::class, 'subject_id' => $assignment->id,
            'metadata' => ['from' => now()->subDays(1)->toIso8601String(), 'to' => $assignment->deadline->toIso8601String()],
        ]);

        $this->actingAs($this->student)->get(route('student.assignments.show', $assignment))
            ->assertSee('Deadline telah diperbarui');
        $this->actingAs($this->student)->get(route('student.assignments.show', $this->make()))
            ->assertDontSee('Deadline telah diperbarui');
    }

    public function test_course_pages_list_assignments_by_role(): void
    {
        $this->make(['title' => 'Tugas Terbit']);
        $this->make(['title' => 'Tugas Draf', 'status' => AssignmentStatus::Draft]);

        $this->actingAs($this->student)->get(route('student.courses.show', $this->course))
            ->assertSee('Tugas Terbit')->assertDontSee('Tugas Draf');
        $this->actingAs($this->course->lecturer)->get(route('lecturer.courses.show', $this->course))
            ->assertSee('Tugas Terbit')->assertSee('Tugas Draf')->assertSee('Buat tugas');
    }

    public function test_sidebar_has_assignment_menu(): void
    {
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee('Tugas');
        $this->actingAs($this->course->lecturer)->get(route('lecturer.dashboard'))->assertSee(route('lecturer.assignments.index'));
    }
}
