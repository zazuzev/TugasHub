<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoursePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_access_rules(): void
    {
        $course = Course::factory()->create();
        $owner = $course->lecturer;
        $enrolled = User::factory()->student()->create();
        $course->students()->attach($enrolled->id);

        $this->assertTrue($owner->can('view', $course));
        $this->assertTrue($owner->can('manage', $course));
        $this->assertTrue($enrolled->can('view', $course));
        $this->assertFalse($enrolled->can('manage', $course));

        $this->assertFalse(User::factory()->lecturer()->create()->can('view', $course));
        $this->assertFalse(User::factory()->lecturer()->create()->can('manage', $course));
        $this->assertFalse(User::factory()->student()->create()->can('view', $course));
        $this->assertFalse(User::factory()->admin()->create()->can('view', $course));
        $this->assertFalse(User::factory()->admin()->create()->can('manage', $course));
    }
}
