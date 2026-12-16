<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentLecturerTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $lecturer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->course = Course::factory()->create();
        $this->lecturer = $this->course->lecturer;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'course_id' => $this->course->id, 'action' => 'draft',
            'title' => 'Tugas 1', 'description' => "Kerjakan soal 1.\nKumpulkan PDF.",
            'deadline' => now()->addDays(7)->format('Y-m-d\TH:i'),
            'max_file_size_mb' => 10, 'allowed_extensions' => ['pdf', 'docx'], 'allow_resubmission' => 1,
        ], $override);
    }

    private function updatePayload(array $override = []): array
    {
        return array_merge(
            collect($this->payload())->except(['course_id', 'action'])->all(),
            $override
        );
    }

    public function test_lecturer_creates_draft_with_server_derived_owner(): void
    {
        $other = User::factory()->lecturer()->create();

        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload([
            'lecturer_id' => $other->id, 'status' => 'published',
        ]))->assertRedirect(route('lecturer.assignments.index'));

        $assignment = Assignment::firstOrFail();
        $this->assertSame($this->lecturer->id, $assignment->lecturer_id);
        $this->assertSame($this->course->id, $assignment->course_id);
        $this->assertSame(AssignmentStatus::Draft, $assignment->status);
        $this->assertSame(10240, $assignment->max_file_size_kb);
        $this->assertSame(['pdf', 'docx'], $assignment->allowed_extensions);
        $this->assertTrue($assignment->allow_resubmission);
        $this->assertDatabaseHas('activity_logs', ['action' => 'assignment.created', 'subject_id' => $assignment->id]);
    }

    public function test_deadline_is_stored_in_app_timezone(): void
    {
        $deadline = now()->addDays(30)->startOfMinute();

        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload([
            'deadline' => $deadline->format('Y-m-d\TH:i'),
        ]));

        $this->assertTrue(Assignment::firstOrFail()->deadline->equalTo($deadline));
    }

    public function test_lecturer_can_create_and_publish_in_one_step(): void
    {
        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload(['action' => 'publish']));

        $this->assertSame(AssignmentStatus::Published, Assignment::firstOrFail()->status);
    }

    public function test_resubmission_unchecked_is_saved_as_false(): void
    {
        $data = collect($this->payload())->except('allow_resubmission')->all();
        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $data);

        $this->assertFalse(Assignment::firstOrFail()->allow_resubmission);
    }

    public function test_cannot_create_in_foreign_or_archived_course(): void
    {
        $foreign = Course::factory()->create();
        $archived = Course::factory()->create(['lecturer_id' => $this->lecturer->id, 'is_active' => false]);

        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload(['course_id' => $foreign->id]))
            ->assertSessionHasErrors('course_id');
        $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload(['course_id' => $archived->id]))
            ->assertSessionHasErrors('course_id');
        $this->assertSame(0, Assignment::count());
    }

    public function test_validation_rules(): void
    {
        $cases = [
            'title' => ['title' => ''],
            'description' => ['description' => ''],
            'deadline-past' => ['deadline' => now()->subDay()->format('Y-m-d\TH:i')],
            'deadline-far' => ['deadline' => now()->addYears(3)->format('Y-m-d\TH:i')],
            'deadline-format' => ['deadline' => 'besok'],
            'deadline-before-start' => ['available_at' => now()->addDays(10)->format('Y-m-d\TH:i')],
            'size-zero' => ['max_file_size_mb' => 0],
            'size-large' => ['max_file_size_mb' => 21],
            'ext-php' => ['allowed_extensions' => ['php']],
            'ext-empty' => ['allowed_extensions' => []],
            'action' => ['action' => 'hapus'],
        ];
        $fields = [
            'title' => 'title', 'description' => 'description', 'deadline-past' => 'deadline',
            'deadline-far' => 'deadline', 'deadline-format' => 'deadline', 'deadline-before-start' => 'deadline',
            'size-zero' => 'max_file_size_mb', 'size-large' => 'max_file_size_mb',
            'ext-php' => 'allowed_extensions.0', 'ext-empty' => 'allowed_extensions', 'action' => 'action',
        ];

        foreach ($cases as $name => $override) {
            $this->actingAs($this->lecturer)->post(route('lecturer.assignments.store'), $this->payload($override))
                ->assertSessionHasErrors($fields[$name]);
        }
        $this->assertSame(0, Assignment::count());
    }

    public function test_non_lecturers_cannot_use_lecturer_routes(): void
    {
        // Tamu diperiksa lebih dulu: actingAs() bertahan sampai akhir test.
        $this->get(route('lecturer.assignments.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->student()->create())->get(route('lecturer.assignments.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('lecturer.assignments.store'), $this->payload())->assertForbidden();
        $this->assertSame(0, Assignment::count());
    }

    public function test_index_lists_only_own_assignments_with_filters(): void
    {
        Assignment::factory()->published()->create(['course_id' => $this->course->id, 'title' => 'Milik Saya']);
        Assignment::factory()->create(['course_id' => $this->course->id, 'title' => 'Draf Saya']);
        Assignment::factory()->published()->create(['title' => 'Milik Orang Lain']);

        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.index'))
            ->assertOk()->assertSee('Milik Saya')->assertSee('Draf Saya')->assertDontSee('Milik Orang Lain');
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.index', ['status' => 'published']))
            ->assertSee('Milik Saya')->assertDontSee('Draf Saya');
    }

    public function test_update_changes_fields_but_not_course(): void
    {
        $assignment = Assignment::factory()->create(['course_id' => $this->course->id]);
        $other = Course::factory()->create(['lecturer_id' => $this->lecturer->id]);

        $this->actingAs($this->lecturer)->put(route('lecturer.assignments.update', $assignment), $this->updatePayload(['title' => 'Judul Baru']))
            ->assertRedirect(route('lecturer.assignments.index'));
        $this->assertSame('Judul Baru', $assignment->refresh()->title);

        $this->actingAs($this->lecturer)->put(route('lecturer.assignments.update', $assignment), $this->updatePayload(['course_id' => $other->id]))
            ->assertSessionHasErrors('course_id');
        $this->assertSame($this->course->id, $assignment->refresh()->course_id);
    }

    public function test_other_lecturer_is_forbidden_even_with_invalid_payload(): void
    {
        $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
        $intruder = User::factory()->lecturer()->create();

        $this->actingAs($intruder)->get(route('lecturer.assignments.edit', $assignment))->assertForbidden();
        $this->actingAs($intruder)->put(route('lecturer.assignments.update', $assignment), ['title' => ''])->assertForbidden();
        $this->actingAs($intruder)->patch(route('lecturer.assignments.publish', $assignment))->assertForbidden();
        $this->actingAs($intruder)->patch(route('lecturer.assignments.archive', $assignment))->assertForbidden();
    }

    public function test_deadline_change_is_logged_only_when_students_could_see_it(): void
    {
        $published = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
        $draft = Assignment::factory()->create(['course_id' => $this->course->id]);
        $new = now()->addDays(20)->format('Y-m-d\TH:i');

        $this->actingAs($this->lecturer)->put(route('lecturer.assignments.update', $published), $this->updatePayload(['deadline' => $new]));
        $this->actingAs($this->lecturer)->put(route('lecturer.assignments.update', $draft), $this->updatePayload(['deadline' => $new]));

        $this->assertDatabaseHas('activity_logs', ['action' => 'assignment.deadline_changed', 'subject_id' => $published->id]);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'assignment.deadline_changed', 'subject_id' => $draft->id]);
    }

    public function test_past_deadline_unchanged_can_stay_when_editing_other_fields(): void
    {
        $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id, 'deadline' => now()->subDays(2)->startOfMinute()]);
        $same = $assignment->deadline->format('Y-m-d\TH:i');

        $this->actingAs($this->lecturer)->put(route('lecturer.assignments.update', $assignment), $this->updatePayload(['deadline' => $same, 'title' => 'Koreksi Judul']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Koreksi Judul', $assignment->refresh()->title);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'assignment.deadline_changed']);
    }

    public function test_publish_archive_and_restore_flow(): void
    {
        $assignment = Assignment::factory()->create(['course_id' => $this->course->id]);

        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.publish', $assignment))->assertSessionHas('success');
        $this->assertSame(AssignmentStatus::Published, $assignment->refresh()->status);
        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.publish', $assignment))->assertSessionHas('error');

        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.archive', $assignment))->assertSessionHas('success');
        $this->assertSame(AssignmentStatus::Archived, $assignment->refresh()->status);
        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.archive', $assignment))->assertSessionHas('error');

        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.publish', $assignment))->assertSessionHas('success');
        $this->assertSame(AssignmentStatus::Published, $assignment->refresh()->status);
        foreach (['assignment.published', 'assignment.archived'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => $action, 'subject_id' => $assignment->id]);
        }
    }

    public function test_cannot_publish_with_past_deadline_or_archived_course(): void
    {
        $past = Assignment::factory()->create(['course_id' => $this->course->id, 'deadline' => now()->subDay()]);
        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.publish', $past))->assertSessionHas('error');
        $this->assertSame(AssignmentStatus::Draft, $past->refresh()->status);

        $archivedCourse = Course::factory()->create(['lecturer_id' => $this->lecturer->id, 'is_active' => false]);
        $draft = Assignment::factory()->create(['course_id' => $archivedCourse->id]);
        $this->actingAs($this->lecturer)->patch(route('lecturer.assignments.publish', $draft))->assertSessionHas('error');
        $this->assertSame(AssignmentStatus::Draft, $draft->refresh()->status);
    }

    public function test_assignments_cannot_be_deleted_via_http(): void
    {
        $assignment = Assignment::factory()->create(['course_id' => $this->course->id]);

        $this->actingAs($this->lecturer)->delete('/lecturer/assignments/'.$assignment->id)->assertStatus(405);
        $this->assertNotNull($assignment->fresh());
    }

    public function test_form_pages_render(): void
    {
        $assignment = Assignment::factory()->create(['course_id' => $this->course->id]);

        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.create', ['course' => $this->course->id]))
            ->assertOk()->assertSee('Simpan dan terbitkan');
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.edit', $assignment))
            ->assertOk()->assertSee('Simpan perubahan');
    }

    public function test_create_page_shows_empty_state_without_active_course(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($lecturer)->get(route('lecturer.assignments.create'))
            ->assertOk()->assertSee('tidak memiliki mata kuliah aktif');
    }
}
