<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUploads;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use CreatesUploads;
    use RefreshDatabase;

    private Course $course;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->course = Course::factory()->create();
        $this->student = User::factory()->student()->create();
        $this->course->students()->attach($this->student->id);
    }

    private function countType(string $type, ?User $user = null): int
    {
        return Notification::where('type', $type)->when($user, fn ($q) => $q->where('user_id', $user->id))->count();
    }

    public function test_migration_adds_reference_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('notifications', ['assignment_id', 'submission_id', 'dedupe_key']));
    }

    public function test_service_deduplicates_per_recipient_and_skips_inactive_users(): void
    {
        $service = app(NotificationService::class);
        $other = User::factory()->student()->create();
        $inactive = User::factory()->student()->inactive()->create();

        $this->assertSame(2, $service->notify([$this->student, $other, $inactive], 'x', 'Judul', 'Pesan', null, null, 'kunci'));
        $this->assertSame(0, $service->notify([$this->student, $other], 'x', 'Judul', 'Pesan', null, null, 'kunci'));
        $this->assertSame(1, $service->notify([$this->student], 'x', 'Judul', 'Pesan', null, null, 'kunci-lain'));
        $this->assertSame(2, $service->notify([$this->student], 'x', 'Tanpa kunci', 'Pesan') + $service->notify([$this->student], 'x', 'Tanpa kunci', 'Pesan'));
        $this->assertSame(0, Notification::where('user_id', $inactive->id)->count());
    }

    public function test_publishing_an_assignment_notifies_enrolled_active_students_once(): void
    {
        $inactive = User::factory()->student()->inactive()->create();
        $outsider = User::factory()->student()->create();
        $this->course->students()->attach($inactive->id);
        $assignment = Assignment::factory()->create(['course_id' => $this->course->id]);
        $lecturer = $this->course->lecturer;

        $this->actingAs($lecturer)->patch(route('lecturer.assignments.publish', $assignment))->assertSessionHas('success');

        $this->assertSame(1, $this->countType('assignment.new', $this->student));
        $this->assertSame(0, $this->countType('assignment.new', $inactive));
        $this->assertSame(0, $this->countType('assignment.new', $outsider));

        // arsip lalu terbit ulang tidak mengirim ulang
        $this->actingAs($lecturer)->patch(route('lecturer.assignments.archive', $assignment));
        $this->actingAs($lecturer)->patch(route('lecturer.assignments.publish', $assignment));
        $this->assertSame(1, $this->countType('assignment.new'));
    }

    public function test_creating_and_publishing_directly_notifies_but_draft_does_not(): void
    {
        $lecturer = $this->course->lecturer;
        $payload = [
            'course_id' => $this->course->id, 'title' => 'Tugas Baru', 'description' => 'Isi',
            'deadline' => now()->addDays(5)->format('Y-m-d\TH:i'), 'max_file_size_mb' => 5,
            'allowed_extensions' => ['pdf'], 'allow_resubmission' => 1,
        ];

        $this->actingAs($lecturer)->post(route('lecturer.assignments.store'), $payload + ['action' => 'draft']);
        $this->assertSame(0, $this->countType('assignment.new'));

        $this->actingAs($lecturer)->post(route('lecturer.assignments.store'), ['title' => 'Terbit Langsung'] + $payload + ['action' => 'publish']);
        $this->assertSame(1, $this->countType('assignment.new', $this->student));
    }

    public function test_assignment_not_yet_available_is_announced_by_the_scheduler_when_it_opens(): void
    {
        $assignment = Assignment::factory()->published()->create([
            'course_id' => $this->course->id, 'available_at' => now()->addHour(), 'deadline' => now()->addDays(7),
        ]);

        Artisan::call('tugashub:send-scheduled-notifications');
        $this->assertSame(0, $this->countType('assignment.new'));

        $this->travel(2)->hours();
        Artisan::call('tugashub:send-scheduled-notifications');
        Artisan::call('tugashub:send-scheduled-notifications');

        $this->assertSame(1, $this->countType('assignment.new', $this->student));
    }

    public function test_successful_submission_creates_a_notification(): void
    {
        $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id, 'allowed_extensions' => ['pdf']]);

        $this->actingAs($this->student)->post(route('student.submissions.store', $assignment), ['file' => $this->pdfUpload()]);

        $this->assertSame(1, $this->countType('submission.received', $this->student));
        $this->assertStringContainsString('tepat waktu', Notification::where('type', 'submission.received')->value('message'));

        $this->travelTo($assignment->deadline->copy()->addMinute());
        $late = Assignment::factory()->published()->create(['course_id' => $this->course->id, 'allowed_extensions' => ['pdf'], 'deadline' => now()->subHour()]);
        $this->actingAs($this->student)->post(route('student.submissions.store', $late), ['file' => $this->pdfUpload()]);
        $this->assertStringContainsString('TERLAMBAT', Notification::where('type', 'submission.received')->latest('id')->value('message'));
    }

    public function test_notification_page_lists_only_own_notifications_with_unread_badge(): void
    {
        $other = User::factory()->student()->create();
        $service = app(NotificationService::class);
        $service->notify([$this->student], 'x', 'Milik Saya', 'Pesan');
        $service->notify([$other], 'x', 'Milik Orang Lain', 'Pesan');

        $this->actingAs($this->student)->get(route('student.notifications.index'))
            ->assertOk()->assertSee('Milik Saya')->assertDontSee('Milik Orang Lain');
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee('bg-danger', false);
    }

    public function test_opening_marks_read_and_redirects_to_the_target(): void
    {
        $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id]);
        app(NotificationService::class)->notify([$this->student], 'assignment.new', 'Baru', 'Pesan', $assignment);
        $item = Notification::firstOrFail();

        $this->actingAs($this->student)->get(route('student.notifications.open', $item->id))
            ->assertRedirect(route('student.assignments.show', $assignment));

        $this->assertNotNull($item->refresh()->read_at);
    }

    public function test_cannot_open_or_read_other_peoples_notifications(): void
    {
        $other = User::factory()->student()->create();
        app(NotificationService::class)->notify([$other], 'x', 'Rahasia', 'Pesan');
        $theirs = Notification::firstOrFail();

        $this->actingAs($this->student)->get(route('student.notifications.open', $theirs->id))->assertNotFound();
        $this->actingAs($this->student)->post(route('student.notifications.read-all'));

        $this->assertNull($theirs->refresh()->read_at);
    }

    public function test_mark_all_read_and_role_protection(): void
    {
        app(NotificationService::class)->notify([$this->student], 'x', 'Satu', 'Pesan');
        app(NotificationService::class)->notify([$this->student], 'x', 'Dua', 'Pesan');

        $this->get(route('student.notifications.index'))->assertRedirect(route('login'));
        $this->actingAs($this->course->lecturer)->get(route('student.notifications.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('student.notifications.read-all'))->assertForbidden();

        $this->actingAs($this->student)->post(route('student.notifications.read-all'))->assertSessionHas('success');
        $this->assertSame(0, $this->student->notifications()->unread()->count());
    }

    public function test_empty_state(): void
    {
        $this->actingAs($this->student)->get(route('student.notifications.index'))->assertOk()->assertSee('Belum ada notifikasi');
    }
}
