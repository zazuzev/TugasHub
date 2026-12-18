<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Notification;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Str;

/** Satu-satunya tempat notifikasi dibuat. Anti-duplikat lewat unique index dedupe_key. */
class NotificationService
{
    public function notify(
        iterable $recipients,
        string $type,
        string $title,
        string $message,
        ?Assignment $assignment = null,
        ?Submission $submission = null,
        ?string $dedupe = null,
    ): int {
        $now = now();
        $rows = [];

        foreach ($recipients as $user) {
            if (! $user->is_active) {
                continue;
            }
            $rows[] = [
                'user_id' => $user->id,
                'assignment_id' => $assignment?->id,
                'submission_id' => $submission?->id,
                'title' => Str::limit($title, 250, ''),
                'message' => $message,
                'type' => $type,
                'dedupe_key' => $dedupe ? $dedupe.':u'.$user->id : null,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $inserted = 0;
        foreach (array_chunk($rows, 200) as $chunk) {
            $inserted += Notification::query()->insertOrIgnore($chunk);
        }

        return $inserted;
    }

    /** Tugas baru: hanya jika sudah terbit dan sudah tersedia; yang belum tersedia ditangani scheduler. */
    public function assignmentPublished(Assignment $assignment): int
    {
        $assignment->loadMissing('course.lecturer');

        if (! $assignment->course->is_active || ($assignment->available_at && $assignment->available_at->gt(now()))) {
            return 0;
        }

        return $this->notify(
            $assignment->course->students()->where('users.is_active', true)->get(),
            'assignment.new',
            'Tugas baru: '.$assignment->title,
            "{$assignment->course->course_name}: deadline {$this->when($assignment)}.",
            $assignment,
            null,
            'assignment.new:a'.$assignment->id,
        );
    }

    /** $revisionId: ID activity_logs dari pengumpulan/penggantian ini (unik per perubahan sah). */
    public function submissionReceived(User $student, Submission $submission, int $revisionId): int
    {
        $submission->loadMissing('assignment');

        return $this->notify(
            [$student], 'submission.received', 'Pengumpulan diterima',
            "File untuk \"{$submission->assignment->title}\" tercatat ".($submission->is_late ? 'TERLAMBAT' : 'tepat waktu').'.',
            $submission->assignment, $submission,
            'submission.received:s'.$submission->id.':r'.$revisionId,
        );
    }

    public function gradePublished(Submission $submission): int
    {
        return $this->forSubmission($submission, 'grade.published', 'Nilai diterbitkan',
            'Nilai untuk "%s" sudah tersedia.', 'grade.published:s'.$submission->id);
    }

    public function feedbackAvailable(Submission $submission): int
    {
        return $this->forSubmission($submission, 'feedback.new', 'Feedback baru tersedia',
            'Dosen memberi feedback untuk "%s".', 'feedback.new:s'.$submission->id);
    }

    /** $revisionId: ID activity_logs 'submission.graded' dari perubahan ini. */
    public function gradeUpdated(Submission $submission, int $revisionId): int
    {
        return $this->forSubmission($submission, 'grade.updated', 'Nilai/feedback diperbarui',
            'Nilai atau feedback untuk "%s" diperbarui oleh dosen.',
            'grade.updated:s'.$submission->id.':r'.$revisionId);
    }

    /** Pengingat untuk mahasiswa aktif terdaftar yang belum mengumpulkan. $kind: h24 atau h3. */
    public function remind(Assignment $assignment, string $kind): int
    {
        $assignment->loadMissing('course');
        $label = $kind === 'h3' ? 'sekitar 3 jam' : 'kurang dari 24 jam';
        $sent = 0;

        User::query()->where('role', 'student')->where('is_active', true)
            ->whereHas('enrolledCourses', fn ($q) => $q->where('courses.id', $assignment->course_id))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('assignment_id', $assignment->id))
            ->chunkById(500, function ($students) use ($assignment, $kind, $label, &$sent) {
                $sent += $this->notify(
                    $students, 'reminder.'.$kind, 'Pengingat deadline: '.$assignment->title,
                    "Deadline {$this->when($assignment)} ({$label} lagi). Anda belum mengumpulkan tugas ini.",
                    $assignment, null,
                    "reminder.{$kind}:a{$assignment->id}:d{$assignment->deadline->timestamp}",
                );
            });

        return $sent;
    }

    private function forSubmission(Submission $submission, string $type, string $title, string $format, string $dedupe): int
    {
        $submission->loadMissing('assignment', 'student');

        return $this->notify(
            [$submission->student], $type, $title, sprintf($format, $submission->assignment->title),
            $submission->assignment, $submission, $dedupe,
        );
    }

    private function when(Assignment $assignment): string
    {
        return $assignment->deadline->translatedFormat('j M Y, H:i').' '.$assignment->deadline->format('T');
    }
}
