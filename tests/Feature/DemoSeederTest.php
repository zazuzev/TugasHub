<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_matches_specification(): void
    {
        Storage::fake('local');
        config(['demo.password' => 'password-demo-uji-123']);

        $this->seed(DemoSeeder::class);

        $this->assertSame(1, Faculty::count());
        $this->assertSame(2, StudyProgram::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(2, User::where('role', 'lecturer')->count());
        $this->assertSame(5, User::where('role', 'student')->count());
        $this->assertSame(3, Course::count());
        $this->assertGreaterThanOrEqual(3, Assignment::count());
        $this->assertTrue(Assignment::where('status', 'draft')->exists());
        $this->assertTrue(Submission::where('is_late', true)->exists());
        $this->assertTrue(Submission::whereNotNull('grade_published_at')->exists());
        $this->assertTrue(Submission::whereNotNull('score')->whereNull('grade_published_at')->exists());

        $admin = User::where('email', 'admin@demo.tugashub.test')->firstOrFail();
        $this->assertNotSame('password-demo-uji-123', $admin->password);
        $this->assertTrue(Hash::check('password-demo-uji-123', $admin->password));

        foreach (Submission::all() as $submission) {
            Storage::disk('local')->assertExists($submission->file_path);
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        Storage::fake('local');

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(8, User::count());
    }

    public function test_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);
        // Dipanggil langsung: db:seed di production akan berhenti di prompt konfirmasi.
        app(DemoSeeder::class)->run();
    }
}
