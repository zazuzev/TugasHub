<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Notification;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $lecturer;

    private User $student;

    private User $classmate;

    private Assignment $assignment;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->course = Course::factory()->create();
        $this->lecturer = $this->course->lecturer;
        $this->student = User::factory()->student()->create(['name' => 'Mhs Satu']);
        $this->classmate = User::factory()->student()->create(['name' => 'Mhs Dua']);
        $this->course->students()->attach([$this->student->id, $this->classmate->id]);
        $this->assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
        $this->submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);
    }

    private function grade(array $data = [], ?User $as = null, ?Submission $submission = null)
    {
        return $this->actingAs($as ?? $this->lecturer)->put(
            route('lecturer.submissions.grade.update', $submission ?? $this->submission),
            array_merge(['score' => '87.5', 'feedback' => 'Bagus sekali', 'action' => 'save'], $data)
        );
    }

    private function notifications(string $type, ?User $user = null): int
    {
        return Notification::where('type', $type)->where('user_id', ($user ?? $this->student)->id)->count();
    }

    public function test_roster_shows_every_enrolled_student_and_summary(): void
    {
        $response = $this->actingAs($this->lecturer)->get(route('lecturer.assignments.submissions', $this->assignment));

        $response->assertOk()->assertSee('Mhs Satu')->assertSee('Mhs Dua')->assertSee('Belum mengumpulkan');
        $response->assertViewHas('summary', fn ($s) => $s['students'] === 2 && $s['submitted'] === 1 && $s['missing'] === 1 && $s['ungraded'] === 1);
    }

    public function test_roster_filters(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.submissions', [$this->assignment, 'status' => 'missing']))
            ->assertSee('Mhs Dua')->assertDontSee('Mhs Satu');
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.submissions', [$this->assignment, 'status' => 'ontime']))
            ->assertSee('Mhs Satu')->assertDontSee('Mhs Dua');
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.submissions', [$this->assignment, 'status' => 'late']))
            ->assertDontSee('Mhs Satu');
    }

    public function test_only_the_course_lecturer_can_open_roster_and_grade_pages(): void
    {
        $this->get(route('lecturer.assignments.submissions', $this->assignment))->assertRedirect(route('login'));

        $intruders = [User::factory()->lecturer()->create(), User::factory()->admin()->create(), $this->student];
        foreach ($intruders as $user) {
            $this->actingAs($user)->get(route('lecturer.assignments.submissions', $this->assignment))->assertForbidden();
            $this->actingAs($user)->get(route('lecturer.submissions.grade', $this->submission))->assertForbidden();
            $this->grade([], $user)->assertForbidden();
            $this->grade(['score' => 'rusak'], $user)->assertForbidden();   // 403, bukan pesan validasi
            $this->actingAs($user)->patch(route('lecturer.submissions.publish', $this->submission))->assertForbidden();
        }

        $this->assertNull($this->submission->refresh()->score);
        $this->assertSame(0, Notification::count());
    }

    public function test_grade_page_renders_with_download_link(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.submissions.grade', $this->submission))
            ->assertOk()->assertSee('Mhs Satu')->assertSee(route('submissions.download', $this->submission))
            ->assertSee('Belum ada riwayat penilaian');
    }

    public function test_draft_grade_is_saved_hidden_and_silent(): void
    {
        $this->grade()->assertSessionHas('success');

        $s = $this->submission->refresh();
        $this->assertSame('87.50', $s->score);
        $this->assertSame('Bagus sekali', $s->feedback);
        $this->assertSame($this->lecturer->id, $s->graded_by);
        $this->assertNotNull($s->graded_at);
        $this->assertNull($s->grade_published_at);
        $this->assertSame(0, Notification::count());

        $this->actingAs($this->student)->get(route('student.submissions.show', $s))
            ->assertSee('Belum ada nilai yang dipublikasikan')->assertDontSee('Bagus sekali');
    }

    public function test_score_validation(): void
    {
        foreach (['', '-1', '100.01', '101', 'abc', '85.123', '1e2', '8,5'] as $bad) {
            $this->grade(['score' => $bad])->assertSessionHasErrors('score');
        }
        $this->grade(['feedback' => str_repeat('a', 5001)])->assertSessionHasErrors('feedback');
        $this->grade(['action' => 'hapus'])->assertSessionHasErrors('action');
        $this->assertNull($this->submission->refresh()->score);

        foreach (['0', '100', '99.99', '50'] as $good) {
            $this->grade(['score' => $good])->assertSessionHasNoErrors();
            $this->assertEquals((float) $good, (float) $this->submission->refresh()->score);
        }
    }

    public function test_client_cannot_set_server_controlled_fields(): void
    {
        $other = User::factory()->lecturer()->create();

        $this->grade(['graded_by' => $other->id, 'grade_published_at' => now()->toDateTimeString(), 'student_id' => $this->classmate->id, 'is_late' => 1]);

        $s = $this->submission->refresh();
        $this->assertSame($this->lecturer->id, $s->graded_by);
        $this->assertNull($s->grade_published_at);
        $this->assertSame($this->student->id, $s->student_id);
        $this->assertFalse($s->is_late);
    }

    public function test_publish_while_saving_notifies_only_the_owner(): void
    {
        $this->grade(['action' => 'publish'])->assertSessionHas('success');

        $this->assertNotNull($this->submission->refresh()->grade_published_at);
        $this->assertSame(1, $this->notifications('grade.published'));
        $this->assertSame(1, $this->notifications('feedback.new'));
        $this->assertSame(0, Notification::where('user_id', $this->classmate->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->lecturer->id)->count());

        $this->actingAs($this->student)->get(route('student.submissions.show', $this->submission))
            ->assertSee('Penilaian')->assertSee('Bagus sekali')->assertSee('>87.5</span>', false);
    }

    public function test_publish_without_feedback_sends_no_feedback_notification(): void
    {
        $this->grade(['action' => 'publish', 'feedback' => ''])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->notifications('grade.published'));
        $this->assertSame(0, $this->notifications('feedback.new'));
    }

    public function test_saved_draft_can_be_published_later(): void
    {
        $this->grade();
        $this->actingAs($this->lecturer)->patch(route('lecturer.submissions.publish', $this->submission))->assertSessionHas('success');

        $this->assertNotNull($this->submission->refresh()->grade_published_at);
        $this->assertSame(1, $this->notifications('grade.published'));

        $this->actingAs($this->lecturer)->patch(route('lecturer.submissions.publish', $this->submission))->assertSessionHas('error');
        $this->assertSame(1, $this->notifications('grade.published'));
    }

    public function test_cannot_publish_without_a_score(): void
    {
        $this->actingAs($this->lecturer)->patch(route('lecturer.submissions.publish', $this->submission))->assertSessionHas('error');

        $this->assertNull($this->submission->refresh()->grade_published_at);
        $this->assertSame(0, Notification::count());
    }

    public function test_update_after_publish_is_logged_notified_and_keeps_history(): void
    {
        $this->grade(['action' => 'publish']);
        $publishedAt = $this->submission->refresh()->grade_published_at;

        $this->grade(['score' => '90', 'feedback' => 'Bagus sekali'])->assertSessionHas('success');
        $this->grade(['score' => '95', 'feedback' => 'Revisi akhir'])->assertSessionHas('success');

        $s = $this->submission->refresh();
        $this->assertSame('95.00', $s->score);
        $this->assertEquals($publishedAt, $s->grade_published_at);
        $this->assertSame(2, $this->notifications('grade.updated'));
        $this->assertSame(1, $this->notifications('grade.published'));

        $logs = ActivityLog::where('action', 'submission.graded')->where('subject_id', $s->id)->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(
    [null, 87.5, 90.0],
    $logs->map(fn ($l) => isset($l->metadata['old_score']) ? (float) $l->metadata['old_score'] : null)->all()
);
        $this->assertSame(
    [87.5, 90.0, 95.0],
    $logs->map(fn ($l) => (float) $l->metadata['new_score'])->all()
);
        $this->assertSame('Bagus sekali', $logs[1]->metadata['old_feedback']);
        $this->assertSame('Revisi akhir', $logs[2]->metadata['new_feedback']);
        $this->assertSame($this->lecturer->id, $logs[2]->user_id);
        $this->assertTrue($logs[2]->metadata['was_published']);

        $this->actingAs($this->lecturer)->get(route('lecturer.submissions.grade', $s))
            ->assertOk()->assertSee('87.50')->assertSee('90.00')->assertSee('95.00')->assertSee('Revisi akhir');
    }

    public function test_feedback_added_after_publish_sends_feedback_notification_once(): void
    {
        $this->grade(['action' => 'publish', 'feedback' => '']);

        $this->grade(['feedback' => 'Catatan tambahan']);
        $this->grade(['feedback' => 'Catatan tambahan diperbaiki']);

        $this->assertSame(1, $this->notifications('feedback.new'));
        $this->assertSame(1, $this->notifications('grade.updated'));
    }

    public function test_saving_identical_values_changes_nothing(): void
    {
        $this->grade(['action' => 'publish']);
        $logs = ActivityLog::where('action', 'submission.graded')->count();
        $notifications = Notification::count();

        $this->grade()->assertSessionHas('success', 'Tidak ada perubahan untuk disimpan.');

        $this->assertSame($logs, ActivityLog::where('action', 'submission.graded')->count());
        $this->assertSame($notifications, Notification::count());
    }

    public function test_grading_locks_student_resubmission(): void
    {
        $this->grade();

        $service = app(\App\Services\SubmissionService::class);
        $this->assertStringContainsString('sudah dinilai', $service->denyReason($this->assignment, $this->submission->refresh()));
    }

    public function test_grading_follows_the_current_course_lecturer(): void
    {
        $new = User::factory()->lecturer()->create();
        $this->course->update(['lecturer_id' => $new->id]);

        $this->grade([], $this->lecturer)->assertForbidden();
        $this->grade([], $new)->assertSessionHasNoErrors();
        $this->assertSame($new->id, $this->submission->refresh()->graded_by);
    }

    public function test_assignment_list_links_to_roster(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.assignments.index'))
            ->assertOk()->assertSee(route('lecturer.assignments.submissions', $this->assignment));
    }
}
