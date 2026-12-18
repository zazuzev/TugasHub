<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Notification;
use App\Models\Submission;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GradingService;
use App\Services\NotificationService;
use App\Services\SubmissionFileInspector;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\Concerns\CreatesUploads;
use Tests\TestCase;

/** Identitas unik tiap perubahan = ID activity_logs; log, data, dan notifikasi satu transaksi. */
class NotificationRevisionTest extends TestCase
{
    use CreatesUploads;
    use RefreshDatabase;

    private Course $course;

    private User $student;

    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->course = Course::factory()->create();
        $this->student = User::factory()->student()->create();
        $this->course->students()->attach($this->student->id);
        $this->assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id, 'allowed_extensions' => ['pdf']]);
    }

    private function failingNotifications(string $method): NotificationService
    {
        $mock = Mockery::mock(NotificationService::class);
        $mock->shouldReceive($method)->andThrow(new RuntimeException('notifikasi gagal'));

        return $mock;
    }

    private function types(string $type): int
    {
        return Notification::where('type', $type)->count();
    }

    public function test_back_to_back_submissions_each_get_their_own_notification(): void
    {
        $service = app(SubmissionService::class);

        $service->submit($this->student, $this->assignment, $this->pdfUpload('satu.pdf'));
        $service->submit($this->student, $this->assignment, $this->pdfUpload('dua.pdf'));
        $service->submit($this->student, $this->assignment, $this->pdfUpload('tiga.pdf'));

        $this->assertSame(3, $this->types('submission.received'));
        $this->assertSame(3, ActivityLog::whereIn('action', ['submission.created', 'submission.replaced'])->count());
    }

    public function test_retrying_the_same_revision_never_duplicates(): void
    {
        $submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);
        $service = app(NotificationService::class);

        $this->assertSame(1, $service->submissionReceived($this->student, $submission, 501));
        $this->assertSame(0, $service->submissionReceived($this->student, $submission, 501));
        $this->assertSame(1, $service->submissionReceived($this->student, $submission, 502));

        $this->assertSame(1, $service->gradeUpdated($submission, 700));
        $this->assertSame(0, $service->gradeUpdated($submission, 700));
        $this->assertSame(1, $service->gradeUpdated($submission, 701));
    }

    public function test_every_grade_change_in_the_same_second_notifies_separately(): void
    {
        $lecturer = $this->course->lecturer;
        $submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);
        $grading = app(GradingService::class);

        $grading->save($lecturer, $submission, 80.0, 'ok', true);
        foreach ([81.0, 82.0, 83.0] as $score) {
            $grading->save($lecturer, $submission, $score, 'ok', false);
        }

        $this->assertSame(3, $this->types('grade.updated'));
        $this->assertSame(1, $this->types('grade.published'));
    }

    public function test_first_publish_rolls_back_everything_when_notification_fails(): void
    {
        $submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);
        $grading = new GradingService(app(ActivityLogger::class), $this->failingNotifications('gradePublished'));

        try {
            $grading->save($this->course->lecturer, $submission, 80.0, 'ok', true);
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('notifikasi gagal', $e->getMessage());
        }

        $fresh = $submission->refresh();
        $this->assertNull($fresh->score);
        $this->assertNull($fresh->graded_at);
        $this->assertNull($fresh->grade_published_at);
        $this->assertSame(0, ActivityLog::where('action', 'submission.graded')->count());
        $this->assertSame(0, Notification::count());
    }

    public function test_update_after_publish_rolls_back_when_notification_fails(): void
    {
        $submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);
        app(GradingService::class)->save($this->course->lecturer, $submission, 80.0, 'ok', true);
        $logs = ActivityLog::where('action', 'submission.graded')->count();
        $notifications = Notification::count();

        $failing = new GradingService(app(ActivityLogger::class), $this->failingNotifications('gradeUpdated'));
        try {
            $failing->save($this->course->lecturer, $submission->refresh(), 95.0, 'ok', false);
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException) {
        }

        $this->assertSame('80.00', $submission->refresh()->score);
        $this->assertSame($logs, ActivityLog::where('action', 'submission.graded')->count());
        $this->assertSame($notifications, Notification::count());
    }

    public function test_failed_notification_cancels_a_new_submission_and_removes_its_file(): void
    {
        $service = new SubmissionService(app(SubmissionFileInspector::class), app(ActivityLogger::class), $this->failingNotifications('submissionReceived'));

        try {
            $service->submit($this->student, $this->assignment, $this->pdfUpload());
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, Submission::count());
        $this->assertSame(0, ActivityLog::whereIn('action', ['submission.created', 'submission.replaced'])->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failed_notification_keeps_the_previous_submission_and_file(): void
    {
        app(SubmissionService::class)->submit($this->student, $this->assignment, $this->pdfUpload('lama.pdf'));
        $before = Submission::firstOrFail();

        $failing = new SubmissionService(app(SubmissionFileInspector::class), app(ActivityLogger::class), $this->failingNotifications('submissionReceived'));
        try {
            $failing->submit($this->student, $this->assignment, $this->pdfUpload('baru.pdf'));
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException) {
        }

        $after = Submission::firstOrFail();
        $this->assertSame('lama.pdf', $after->original_filename);
        $this->assertSame($before->file_path, $after->file_path);
        $this->assertSame([$before->file_path], Storage::disk('local')->allFiles());
        $this->assertSame(1, $this->types('submission.received'));
    }

    public function test_activity_logger_returns_the_stored_log(): void
    {
        $log = app(ActivityLogger::class)->record($this->student, 'uji.aksi', $this->assignment, ['a' => 1]);

        $this->assertInstanceOf(ActivityLog::class, $log);
        $this->assertTrue($log->exists);
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'action' => 'uji.aksi', 'subject_id' => $this->assignment->id]);
    }
}
