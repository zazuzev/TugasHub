<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUploads;
use Tests\TestCase;

class SubmissionFlowTest extends TestCase
{
    use CreatesUploads;
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        $this->student = User::factory()->student()->create();
        $this->course = Course::factory()->create();
        $this->course->students()->attach($this->student->id);
        $this->assignment = $this->newAssignment();
    }

    private function newAssignment(array $attributes = []): Assignment
    {
        return Assignment::factory()->published()->create(array_merge([
            'course_id' => $this->course->id,
            'allowed_extensions' => ['pdf', 'docx', 'zip', 'doc'],
            'deadline' => now()->addDays(7),
        ], $attributes));
    }

    private function submit(UploadedFile $file, ?Assignment $assignment = null, array $extra = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->student)
            ->post(route('student.submissions.store', $assignment ?? $this->assignment), ['file' => $file] + $extra);
    }

    private function files(): array
    {
        return Storage::disk('local')->allFiles();
    }

    public function test_first_submission_is_stored_in_private_storage(): void
    {
        $file = $this->pdfUpload('laporan akhir.pdf');
        $size = $file->getSize();

        $response = $this->submit($file);

        $submission = Submission::firstOrFail();
        $response->assertRedirect(route('student.submissions.show', $submission));
        $this->assertSame($this->student->id, $submission->student_id);
        $this->assertSame('laporan akhir.pdf', $submission->original_filename);
        $this->assertSame($size, $submission->file_size);
        $this->assertSame('application/pdf', $submission->mime_type);
        $this->assertFalse($submission->is_late);
        $this->assertStringStartsWith("submissions/{$this->assignment->id}/{$this->student->id}/", $submission->file_path);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.pdf$/', $submission->stored_filename);
        Storage::disk('local')->assertExists($submission->file_path);
        Storage::disk('public')->assertMissing($submission->file_path);
        $this->assertNotContains($submission->file_path, Storage::disk('public')->allFiles());
        $this->assertDatabaseHas('activity_logs', ['action' => 'submission.created', 'subject_id' => $submission->id, 'user_id' => $this->student->id]);
    }

    public function test_stored_file_is_not_reachable_by_public_url(): void
    {
        $this->submit($this->pdfUpload());
        $submission = Submission::firstOrFail();

        $this->get('/storage/'.$submission->file_path)->assertNotFound();
        $this->get('/'.$submission->file_path)->assertNotFound();
    }

    public function test_client_cannot_spoof_server_controlled_fields(): void
    {
        $other = User::factory()->student()->create();

        $this->submit($this->pdfUpload(), null, [
            'is_late' => 1, 'submitted_at' => '2000-01-01 00:00:00', 'student_id' => $other->id,
            'score' => 100, 'feedback' => 'x', 'graded_at' => now()->toDateTimeString(),
        ]);

        $submission = Submission::firstOrFail();
        $this->assertSame($this->student->id, $submission->student_id);
        $this->assertFalse($submission->is_late);
        $this->assertTrue($submission->submitted_at->diffInMinutes(now(), true) < 2);
        $this->assertNull($submission->score);
        $this->assertNull($submission->graded_at);
    }

    public function test_late_flag_comes_from_the_server_clock(): void
    {
        $this->travelTo($this->assignment->deadline->copy()->addMinute());

        $this->submit($this->pdfUpload(), null, ['is_late' => 0])->assertSessionHas('success');

        $this->assertTrue(Submission::firstOrFail()->is_late);
        $this->assertStringContainsString('terlambat', session('success'));
    }

    public function test_first_submission_after_deadline_is_allowed_and_flagged(): void
    {
        $late = $this->newAssignment(['deadline' => now()->subHour()]);

        $this->actingAs($this->student)->get(route('student.submissions.create', $late))
            ->assertOk()->assertSee('Deadline sudah lewat');
        $this->submit($this->pdfUpload(), $late)->assertSessionHasNoErrors();

        $this->assertTrue(Submission::where('assignment_id', $late->id)->firstOrFail()->is_late);
    }

    public function test_invalid_files_are_rejected_and_nothing_is_stored(): void
    {
        $cases = [
            'format tidak diizinkan' => $this->ooxmlUpload('tugas.xlsx', 'xl/workbook.xml'),
            'php' => $this->fakeContentUpload('shell.php', '<?php echo 1;'),
            'ganda' => $this->fakeContentUpload('tugas.pdf.php', "%PDF-1.4\n"),
            'tanpa ekstensi' => $this->fakeContentUpload('tugas', "%PDF-1.4\n"),
            'exe menyamar pdf' => $this->fakeContentUpload('tugas.pdf', "MZ\x90\x00\x03"),
            'zip biasa menyamar docx' => $this->zipUpload('tugas.docx'),
            'pdf menyamar doc' => $this->fakeContentUpload('tugas.doc', "%PDF-1.4\n"),
            'file kosong' => $this->fakeContentUpload('tugas.pdf', ''),
        ];

        foreach ($cases as $label => $file) {
            $this->submit($file)->assertSessionHasErrors('file', null, 'default');
            $this->assertSame(0, Submission::count(), $label);
            $this->assertSame([], $this->files(), $label);
        }
    }

    public function test_missing_file_and_oversized_file_are_rejected(): void
    {
        $this->actingAs($this->student)->post(route('student.submissions.store', $this->assignment), [])
            ->assertSessionHasErrors('file');

        $this->assignment->update(['max_file_size_kb' => 100]);
        $this->submit($this->pdfUpload('besar.pdf', 200))->assertSessionHasErrors('file');
        $this->assertStringContainsString('Ukuran file melebihi', session('errors')->first('file'));
        $this->assertSame(0, Submission::count());
    }

    public function test_all_supported_formats_are_accepted(): void
    {
        $formats = [
            'pdf' => [fn () => $this->pdfUpload(), 'application/pdf'],
            'doc' => [fn () => $this->oleUpload('tugas.doc'), 'application/msword'],
            'docx' => [fn () => $this->ooxmlUpload('tugas.docx'), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'zip' => [fn () => $this->zipUpload('tugas.zip'), 'application/zip'],
        ];

        foreach ($formats as $extension => [$make, $mime]) {
            $assignment = $this->newAssignment(['allowed_extensions' => [$extension]]);
            $this->submit($make(), $assignment)->assertSessionHasNoErrors();

            $submission = Submission::where('assignment_id', $assignment->id)->firstOrFail();
            $this->assertSame($mime, $submission->mime_type, $extension);
            $this->assertStringEndsWith('.'.$extension, $submission->stored_filename);
        }
    }

    public function test_resubmission_replaces_file_and_removes_the_old_one_after_success(): void
    {
        $this->submit($this->pdfUpload('lama.pdf'));
        $first = Submission::firstOrFail();
        $oldPath = $first->file_path;

        $this->submit($this->pdfUpload('baru.pdf'))->assertSessionHas('success');

        $this->assertSame(1, Submission::count());
        $second = Submission::firstOrFail();
        $this->assertSame($first->id, $second->id);
        $this->assertSame('baru.pdf', $second->original_filename);
        $this->assertNotSame($oldPath, $second->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($second->file_path);
        $this->assertCount(1, $this->files());
        $this->assertDatabaseHas('activity_logs', ['action' => 'submission.replaced', 'subject_id' => $second->id]);
    }

    public function test_invalid_replacement_keeps_the_previous_submission(): void
    {
        $this->submit($this->pdfUpload('lama.pdf'));
        $before = Submission::firstOrFail();

        $this->submit($this->fakeContentUpload('baru.pdf', 'bukan pdf'))->assertSessionHasErrors('file');

        $after = Submission::firstOrFail();
        $this->assertSame($before->file_path, $after->file_path);
        $this->assertSame('lama.pdf', $after->original_filename);
        $this->assertSame([$before->file_path], $this->files());
    }

    public function test_resubmission_is_blocked_by_assignment_rules(): void
    {
        // a) tugas tidak mengizinkan pengumpulan ulang
        $noResubmit = $this->newAssignment(['allow_resubmission' => false]);
        $this->submit($this->pdfUpload('a1.pdf'), $noResubmit);
        $this->submit($this->pdfUpload('a2.pdf'), $noResubmit)->assertSessionHasErrors('file');
        $this->assertSame('a1.pdf', Submission::where('assignment_id', $noResubmit->id)->firstOrFail()->original_filename);

        // b) sudah dinilai
        $graded = $this->newAssignment();
        $this->submit($this->pdfUpload('b1.pdf'), $graded);
        Submission::where('assignment_id', $graded->id)->update(['score' => 80, 'graded_at' => now()]);
        $this->submit($this->pdfUpload('b2.pdf'), $graded)->assertSessionHasErrors('file');
        $this->assertSame('b1.pdf', Submission::where('assignment_id', $graded->id)->firstOrFail()->original_filename);

        // c) setelah deadline
        $this->submit($this->pdfUpload('c1.pdf'));
        $this->travelTo($this->assignment->deadline->copy()->addMinute());
        $this->submit($this->pdfUpload('c2.pdf'))->assertSessionHasErrors('file');
        $this->assertSame('c1.pdf', Submission::where('assignment_id', $this->assignment->id)->firstOrFail()->original_filename);

        // tiap tugas hanya menyisakan satu file
        $this->assertCount(3, $this->files());
    }

    public function test_page_explains_why_replacement_is_blocked(): void
    {
        $assignment = $this->newAssignment(['allow_resubmission' => false]);
        $this->submit($this->pdfUpload(), $assignment);

        $this->actingAs($this->student)->get(route('student.submissions.create', $assignment))
            ->assertOk()->assertSee('tidak mengizinkan pengumpulan ulang')->assertDontSee('name="file"', false);
        $this->actingAs($this->student)->get(route('student.assignments.show', $assignment))
            ->assertSee('tidak mengizinkan pengumpulan ulang');
    }

    public function test_upload_routes_require_the_right_user_and_assignment(): void
    {
        $this->get(route('student.submissions.create', $this->assignment))->assertRedirect(route('login'));

        $draft = $this->newAssignment(['status' => AssignmentStatus::Draft]);
        $archived = $this->newAssignment(['status' => AssignmentStatus::Archived]);
        $notYet = $this->newAssignment(['available_at' => now()->addDay()]);
        $foreign = $this->newAssignment(['course_id' => Course::factory()->create()->id]); // tidak terdaftar
        $archivedCourse = Course::factory()->create(['is_active' => false]);
        $archivedCourse->students()->attach($this->student->id);
        $inArchivedCourse = $this->newAssignment(['course_id' => $archivedCourse->id]);

        foreach ([$draft, $archived, $notYet, $foreign, $inArchivedCourse] as $assignment) {
            $this->actingAs($this->student)->get(route('student.submissions.create', $assignment))->assertForbidden();
            $this->submit($this->pdfUpload(), $assignment)->assertForbidden();
        }

        $this->actingAs($this->course->lecturer)->get(route('student.submissions.create', $this->assignment))->assertForbidden();
        $this->submit($this->pdfUpload(), null, [], User::factory()->admin()->create())->assertForbidden();
        $this->assertSame(0, Submission::count());
        $this->assertSame([], $this->files());
    }

    public function test_history_lists_only_own_submissions(): void
    {
        $this->submit($this->pdfUpload('milik-saya.pdf'));
        $other = User::factory()->student()->create();
        $this->course->students()->attach($other->id);
        $this->submit($this->pdfUpload('milik-lain.pdf'), null, [], $other);

        $this->actingAs($this->student)->get(route('student.submissions.index'))
            ->assertOk()->assertSee('milik-saya.pdf')->assertDontSee('milik-lain.pdf');
    }

    public function test_history_empty_state(): void
    {
        $this->actingAs($this->student)->get(route('student.submissions.index'))
            ->assertOk()->assertSee('belum mengumpulkan tugas apa pun');
    }

    public function test_student_cannot_open_another_students_submission(): void
    {
        $other = User::factory()->student()->create();
        $theirs = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'student_id' => $other->id]);

        $this->actingAs($this->student)->get(route('student.submissions.show', $theirs))->assertForbidden();
    }

    public function test_grade_is_hidden_until_published(): void
    {
        $mine = Submission::factory()->graded(false)->create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id]);

        $this->actingAs($this->student)->get(route('student.submissions.show', $mine))
            ->assertOk()->assertSee('Belum ada nilai yang dipublikasikan')->assertDontSee('Baik.')
            ->assertDontSee($mine->stored_filename)->assertDontSee($mine->file_path);
        $this->actingAs($this->student)->get(route('student.submissions.index'))
            ->assertDontSee('<td class="px-4 py-3">85</td>', false);

        $mine->forceFill(['grade_published_at' => now()])->save();

        $this->actingAs($this->student)->get(route('student.submissions.show', $mine))
            ->assertSee('Penilaian')->assertSee('Baik.')->assertSee('>85</span>', false);
    }

    public function test_assignment_page_and_dashboard_reflect_submission(): void
    {
        $this->actingAs($this->student)->get(route('student.assignments.show', $this->assignment))
            ->assertSee('Kumpulkan tugas');
        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertViewHas('stats', ['courses' => 1, 'pending' => 1, 'submitted' => 0, 'graded' => 0]);

        $this->submit($this->pdfUpload('hasil.pdf'));

        $this->actingAs($this->student)->get(route('student.assignments.show', $this->assignment))
            ->assertSee('hasil.pdf')->assertSee('Ganti file')->assertSee('Tepat waktu');
        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertViewHas('stats', ['courses' => 1, 'pending' => 0, 'submitted' => 1, 'graded' => 0]);
    }

    public function test_create_page_shows_rules_and_file_form(): void
    {
        $this->actingAs($this->student)->get(route('student.submissions.create', $this->assignment))
            ->assertOk()->assertSee('name="file"', false)->assertSee('.pdf, .docx, .zip, .doc')->assertSee('multipart/form-data', false);
    }

    public function test_sidebar_has_submission_menu(): void
    {
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee(route('student.submissions.index'));
    }
}
