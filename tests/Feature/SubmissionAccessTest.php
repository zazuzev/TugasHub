<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionAccessTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $student;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        $this->course = Course::factory()->create();
        $this->student = User::factory()->student()->create();
        $this->course->students()->attach($this->student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $this->course->id]);

        $this->submission = Submission::factory()->create([
            'assignment_id' => $assignment->id, 'student_id' => $this->student->id,
            'original_filename' => 'tugas-saya.pdf', 'file_path' => 'submissions/1/1/berkas.pdf', 'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put('submissions/1/1/berkas.pdf', 'ISI-PDF');
    }

    private function download(?User $user = null)
    {
        $request = $user ? $this->actingAs($user) : $this;

        return $request->get(route('submissions.download', $this->submission));
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->download()->assertRedirect(route('login'));
    }

    public function test_owner_downloads_with_safe_headers(): void
    {
        $response = $this->download($this->student);

        $response->assertOk()->assertDownload('tugas-saya.pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('ISI-PDF', $response->streamedContent());
    }

    public function test_other_students_cannot_download_or_view(): void
    {
        $enrolled = User::factory()->student()->create();
        $this->course->students()->attach($enrolled->id);
        $outsider = User::factory()->student()->create();

        foreach ([$enrolled, $outsider] as $user) {
            $this->download($user)->assertForbidden();
            $this->actingAs($user)->get(route('student.submissions.show', $this->submission))->assertForbidden();
        }
    }

    public function test_only_the_course_lecturer_can_download_as_lecturer(): void
    {
        $this->download($this->course->lecturer)->assertOk()->assertDownload('tugas-saya.pdf');
        $this->download(User::factory()->lecturer()->create())->assertForbidden();
    }

    public function test_lecturer_access_follows_current_course_lecturer(): void
    {
        $old = $this->course->lecturer;
        $new = User::factory()->lecturer()->create();
        $this->course->update(['lecturer_id' => $new->id]);

        $this->download($new)->assertOk();
        $this->download($old)->assertForbidden();
    }

    public function test_admin_has_no_implicit_access(): void
    {
        $this->download(User::factory()->admin()->create())->assertForbidden();
    }

    public function test_inactive_lecturer_loses_access(): void
    {
        $lecturer = $this->course->lecturer;
        $lecturer->forceFill(['is_active' => false])->save();

        $this->download($lecturer)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_missing_file_returns_404(): void
    {
        Storage::disk('local')->delete('submissions/1/1/berkas.pdf');

        $this->download($this->student)->assertNotFound();
    }

    public function test_lecturer_cannot_open_student_submission_pages(): void
    {
        $this->actingAs($this->course->lecturer)->get(route('student.submissions.show', $this->submission))->assertForbidden();
        $this->actingAs($this->course->lecturer)->get(route('student.submissions.index'))->assertForbidden();
    }
}
