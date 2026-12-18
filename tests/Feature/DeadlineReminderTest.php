<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Notification;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DeadlineReminderTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $pending;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::factory()->create();
        $this->pending = User::factory()->student()->create();
        $this->course->students()->attach($this->pending->id);
    }

    private function assignment(array $attributes = []): Assignment
    {
        return Assignment::factory()->published()->create(array_merge(['course_id' => $this->course->id], $attributes));
    }

    private function runCommand(): string
    {
        Artisan::call('tugashub:send-scheduled-notifications');

        return Artisan::output();
    }

    private function countType(string $type): int
    {
        return Notification::where('type', $type)->count();
    }

    public function test_24_hour_reminder_goes_only_to_pending_active_enrolled_students(): void
    {
        $assignment = $this->assignment(['deadline' => now()->addHours(20)]);
        $submitted = User::factory()->student()->create();
        $inactive = User::factory()->student()->inactive()->create();
        $outsider = User::factory()->student()->create();
        $this->course->students()->attach([$submitted->id, $inactive->id]);
        Submission::factory()->create(['assignment_id' => $assignment->id, 'student_id' => $submitted->id]);

        $this->runCommand();

        $recipients = Notification::where('type', 'reminder.h24')->pluck('user_id')->all();
        $this->assertSame([$this->pending->id], $recipients);
        $this->assertNotContains($outsider->id, $recipients);
        $this->assertSame(0, $this->countType('reminder.h3'));
    }

    public function test_3_hour_reminder_window(): void
    {
        $this->assignment(['deadline' => now()->addHours(2)]);

        $this->runCommand();

        $this->assertSame(1, $this->countType('reminder.h3'));
        $this->assertSame(0, $this->countType('reminder.h24'));
    }

    public function test_no_reminder_outside_windows_or_after_deadline(): void
    {
        $this->assignment(['deadline' => now()->addHours(30)]);
        $this->assignment(['deadline' => now()->subHour()]);

        $this->runCommand();

        $this->assertSame(0, Notification::count());
    }

    public function test_running_repeatedly_never_duplicates(): void
    {
        $this->assignment(['deadline' => now()->addHours(10)]);

        $this->runCommand();
        $this->runCommand();
        $this->runCommand();

        $this->assertSame(1, $this->countType('reminder.h24'));
    }

    public function test_reminders_follow_the_clock_exactly_once_each(): void
    {
        $this->assignment(['deadline' => now()->addHours(25)]);
        $this->runCommand();
        $this->assertSame(0, Notification::count());

        $this->travel(90)->minutes();      // sisa ~23,5 jam
        $this->runCommand();
        $this->assertSame(1, $this->countType('reminder.h24'));

        $this->travel(21)->hours();        // sisa ~2,5 jam
        $this->runCommand();
        $this->runCommand();
        $this->assertSame(1, $this->countType('reminder.h3'));
        $this->assertSame(1, $this->countType('reminder.h24'));

        $this->travel(1)->hours();         // sisa ~1,5 jam
        $this->runCommand();
        $this->assertSame(2, Notification::count());
    }

    public function test_only_open_assignments_get_reminders(): void
    {
        $this->assignment(['deadline' => now()->addHours(10), 'status' => 'draft']);
        $this->assignment(['deadline' => now()->addHours(10), 'status' => 'archived']);
        $this->assignment(['deadline' => now()->addHours(10), 'available_at' => now()->addHours(1)]);
        $archivedCourse = Course::factory()->create(['is_active' => false]);
        $archivedCourse->students()->attach($this->pending->id);
        $this->assignment(['course_id' => $archivedCourse->id, 'deadline' => now()->addHours(10)]);

        $this->runCommand();

        $this->assertSame(0, Notification::count());
    }

    public function test_changed_deadline_gets_a_fresh_reminder(): void
    {
        $assignment = $this->assignment(['deadline' => now()->addHours(10)]);
        $this->runCommand();
        $this->assertSame(1, $this->countType('reminder.h24'));

        $assignment->update(['deadline' => now()->addHours(12)]);
        $this->runCommand();

        $this->assertSame(2, $this->countType('reminder.h24'));
    }

    public function test_command_reports_counts_and_is_scheduled(): void
    {
        $this->assignment(['deadline' => now()->addHours(10)]);

        $this->assertStringContainsString('pengingat H-24: 1', $this->runCommand());

        Artisan::call('schedule:list');
        $this->assertStringContainsString('tugashub:send-scheduled-notifications', Artisan::output());
    }
}
