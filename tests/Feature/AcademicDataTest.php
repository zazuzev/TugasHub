<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_creates_and_updates_faculty(): void
    {
        $this->actingAs($this->admin)->post(route('admin.faculties.store'), ['name' => 'Fakultas Teknik', 'code' => 'FT'])
            ->assertRedirect(route('admin.faculties.index'));

        $faculty = Faculty::where('code', 'FT')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['action' => 'faculty.created', 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->put(route('admin.faculties.update', $faculty), ['name' => 'Fakultas Teknologi', 'code' => 'FT'])
            ->assertRedirect(route('admin.faculties.index'));
        $this->assertSame('Fakultas Teknologi', $faculty->refresh()->name);
    }

    public function test_faculty_validation(): void
    {
        Faculty::factory()->create(['code' => 'FT']);

        $this->actingAs($this->admin)->post(route('admin.faculties.store'), ['name' => 'Lain', 'code' => 'FT'])
            ->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('admin.faculties.store'), ['name' => '', 'code' => ''])
            ->assertSessionHasErrors(['name', 'code']);
        $this->assertSame(1, Faculty::count());
    }

    public function test_faculty_with_programs_cannot_be_deleted(): void
    {
        $program = StudyProgram::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.faculties.destroy', $program->faculty))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('faculties', ['id' => $program->faculty_id]);
    }

    public function test_empty_faculty_can_be_deleted(): void
    {
        $faculty = Faculty::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.faculties.destroy', $faculty))->assertSessionHas('success');
        $this->assertDatabaseMissing('faculties', ['id' => $faculty->id]);
    }

    public function test_admin_manages_study_program(): void
    {
        $faculty = Faculty::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.study-programs.store'), [
            'faculty_id' => $faculty->id, 'name' => 'Teknik Informatika', 'code' => 'TI',
        ])->assertRedirect(route('admin.study-programs.index'));

        $program = StudyProgram::where('code', 'TI')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.study-programs.update', $program), [
            'faculty_id' => $faculty->id, 'name' => 'Informatika', 'code' => 'TI',
        ])->assertRedirect(route('admin.study-programs.index'));
        $this->assertSame('Informatika', $program->refresh()->name);
    }

    public function test_study_program_validation(): void
    {
        $existing = StudyProgram::factory()->create(['code' => 'TI']);

        $this->actingAs($this->admin)->post(route('admin.study-programs.store'), [
            'faculty_id' => 9999, 'name' => 'X', 'code' => 'TI',
        ])->assertSessionHasErrors(['faculty_id', 'code']);
        $this->assertSame(1, StudyProgram::count());
        $this->assertNotNull($existing->fresh());
    }

    public function test_study_program_in_use_cannot_be_deleted(): void
    {
        $program = StudyProgram::factory()->create();
        User::factory()->student()->create(['study_program_id' => $program->id]);

        $this->actingAs($this->admin)->delete(route('admin.study-programs.destroy', $program))->assertSessionHas('error');
        $this->assertDatabaseHas('study_programs', ['id' => $program->id]);

        $free = StudyProgram::factory()->create();
        $this->actingAs($this->admin)->delete(route('admin.study-programs.destroy', $free))->assertSessionHas('success');
        $this->assertDatabaseMissing('study_programs', ['id' => $free->id]);
    }
}
