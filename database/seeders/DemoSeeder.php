<?php

namespace Database\Seeders;

use App\Enums\AssignmentStatus;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** DATA DEMO untuk pengembangan lokal. Jangan dijalankan di production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DemoSeeder hanya boleh dijalankan di lingkungan lokal.');
        }

        if (User::where('email', 'admin@demo.tugashub.test')->exists()) {
            $this->command?->warn('Data demo sudah ada, seeder dilewati.');

            return;
        }

        $password = config('demo.password');
        $generated = ! $password;
        $password = $password ?: Str::password(14, symbols: false);

        Model::unguarded(fn () => DB::transaction(fn () => $this->seed($password)));

        $this->command?->info('Akun DEMO dibuat (email berakhiran @demo.tugashub.test).');
        $this->command?->warn($generated
            ? "Password DEMO (acak, hanya tampil sekali): {$password}"
            : 'Password DEMO diambil dari DEMO_PASSWORD di .env.');
    }

    private function seed(string $password): void
    {
        $faculty = Faculty::create(['name' => 'DEMO Fakultas Teknologi Informasi', 'code' => 'DEMO-FTI']);
        $ti = StudyProgram::create(['faculty_id' => $faculty->id, 'name' => 'DEMO Teknik Informatika', 'code' => 'DEMO-TI']);
        $si = StudyProgram::create(['faculty_id' => $faculty->id, 'name' => 'DEMO Sistem Informasi', 'code' => 'DEMO-SI']);

        $make = fn (array $attributes) => User::create($attributes + [
            'password' => $password, 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $make(['name' => 'DEMO Admin', 'email' => 'admin@demo.tugashub.test', 'role' => Role::Admin]);

        $lecturers = [];
        foreach ([1, 2] as $i) {
            $lecturers[$i] = $make([
                'name' => "DEMO Dosen {$i}", 'email' => "dosen{$i}@demo.tugashub.test", 'role' => Role::Lecturer,
                'lecturer_number' => sprintf('DEMO-NIDN-%03d', $i), 'study_program_id' => $ti->id,
            ]);
        }

        $students = [];
        foreach (range(1, 5) as $i) {
            $students[$i] = $make([
                'name' => "DEMO Mahasiswa {$i}", 'email' => "mhs{$i}@demo.tugashub.test", 'role' => Role::Student,
                'student_number' => sprintf('DEMO-NIM-%03d', $i), 'study_program_id' => $i <= 3 ? $ti->id : $si->id,
            ]);
        }

        $course = fn (string $code, string $name, User $lecturer) => Course::create([
            'course_code' => $code, 'course_name' => $name, 'lecturer_id' => $lecturer->id,
            'semester' => 'Ganjil', 'academic_year' => '2026/2027', 'is_active' => true,
        ]);
        $web = $course('DEMO-PW101', 'Pemrograman Web', $lecturers[1]);
        $db = $course('DEMO-BD201', 'Basis Data', $lecturers[1]);
        $sa = $course('DEMO-SI301', 'Analisis Sistem', $lecturers[2]);

        $web->students()->attach(array_map(fn ($s) => $s->id, $students), ['joined_at' => now()]);
        $db->students()->attach([$students[1]->id, $students[2]->id, $students[3]->id], ['joined_at' => now()]);
        $sa->students()->attach([$students[3]->id, $students[4]->id, $students[5]->id], ['joined_at' => now()]);

        $assign = fn (Course $c, string $title, Carbon $deadline, AssignmentStatus $status) => Assignment::create([
            'course_id' => $c->id, 'lecturer_id' => $c->lecturer_id, 'title' => $title,
            'description' => 'DEMO: instruksi contoh untuk '.$title.'.', 'deadline' => $deadline,
            'max_file_size_kb' => 10240, 'allowed_extensions' => Assignment::DEFAULT_EXTENSIONS,
            'allow_resubmission' => true, 'status' => $status,
        ]);
        $a1 = $assign($web, 'DEMO Tugas 1: Halaman Statis', now()->addDays(7), AssignmentStatus::Published);
        $a2 = $assign($web, 'DEMO Tugas 2: Form Login', now()->subDays(3), AssignmentStatus::Published);
        $a3 = $assign($db, 'DEMO Tugas 3: ERD', now()->addDays(3), AssignmentStatus::Published);
        $assign($db, 'DEMO Tugas 4: Normalisasi (draft)', now()->addDays(14), AssignmentStatus::Draft);
        $assign($sa, 'DEMO Tugas 5: Use Case', now()->addDays(10), AssignmentStatus::Published);

        $submit = function (Assignment $a, User $student, Carbon $at, array $grade = []) {
            $name = Str::uuid().'.txt';
            $path = 'demo/submissions/'.$name;
            Storage::disk('local')->put($path, 'DEMO: berkas contoh, bukan tugas asli.');

            return Submission::create([
                'assignment_id' => $a->id, 'student_id' => $student->id,
                'stored_filename' => $name, 'original_filename' => 'DEMO-tugas-'.$student->student_number.'.txt',
                'file_path' => $path, 'mime_type' => 'text/plain',
                'file_size' => Storage::disk('local')->size($path),
                'submitted_at' => $at, 'is_late' => $at->gt($a->deadline),
            ] + $grade);
        };
        $graded = fn (User $by, float $score, bool $published) => [
            'score' => $score, 'feedback' => 'DEMO: umpan balik contoh.', 'graded_by' => $by->id,
            'graded_at' => now(), 'grade_published_at' => $published ? now() : null,
        ];

        $submit($a1, $students[1], now()->subHour());
        $submit($a2, $students[1], now()->subDays(4), $graded($lecturers[1], 88, true));
        $submit($a2, $students[2], now()->subDays(2));
        $submit($a2, $students[3], now()->subDays(5), $graded($lecturers[1], 75, false));
        $submit($a3, $students[2], now()->subHours(5));
    }
}
