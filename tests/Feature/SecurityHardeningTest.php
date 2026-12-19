<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function assertSecurityHeaders($response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_security_headers_on_public_authenticated_and_error_responses(): void
    {
        $this->assertSecurityHeaders($this->get('/login'));

        $student = User::factory()->student()->create();
        $this->assertSecurityHeaders($this->actingAs($student)->get(route('student.dashboard')));
        $this->assertSecurityHeaders($this->actingAs($student)->get(route('admin.users.index'))->assertForbidden());
    }

    public function test_upload_endpoint_is_rate_limited_per_user(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        $course->students()->attach($student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($student)->post(route('student.submissions.store', $assignment), [])->assertStatus(302);
        }
        $this->actingAs($student)->post(route('student.submissions.store', $assignment), [])->assertStatus(429);

        // pengguna lain tidak terdampak
        $other = User::factory()->student()->create();
        $course->students()->attach($other->id);
        $this->actingAs($other)->post(route('student.submissions.store', $assignment), [])->assertStatus(302);
    }

    public function test_grading_endpoint_is_rate_limited(): void
    {
        $submission = Submission::factory()->create();
        $lecturer = $submission->assignment->course->lecturer;

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($lecturer)->put(route('lecturer.submissions.grade.update', $submission), ['score' => 'x', 'action' => 'save'])->assertStatus(302);
        }
        $this->actingAs($lecturer)->put(route('lecturer.submissions.grade.update', $submission), ['score' => 'x', 'action' => 'save'])->assertStatus(429);
        $this->actingAs($lecturer)->patch(route('lecturer.submissions.publish', $submission))->assertStatus(429);
        $this->assertNull($submission->refresh()->score);
    }

    public function test_password_endpoint_limit_is_separate_from_upload_limit(): void
    {
        $student = User::factory()->student()->create();
        $payload = ['current_password' => 'salah', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'];

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($student)->put(route('student.profile.password'), $payload)->assertSessionHasErrors('current_password');
        }
        $this->actingAs($student)->put(route('student.profile.password'), $payload)->assertStatus(429);

        $course = Course::factory()->create();
        $course->students()->attach($student->id);
        $assignment = Assignment::factory()->published()->create(['course_id' => $course->id]);
        $this->actingAs($student)->post(route('student.submissions.store', $assignment), [])->assertStatus(302);
    }

    public function test_csrf_is_enforced_outside_the_testing_shortcut(): void
    {
        $this->app['env'] = 'local';   // jalan pintas CSRF hanya aktif di environment "testing"

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'x'])
            ->assertStatus(419)->assertSee('Sesi berakhir');
    }
}
