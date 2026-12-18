<?php

namespace App\Services;

use App\Exceptions\SubmissionException;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GradingService
{
    public function __construct(private ActivityLogger $log, private NotificationService $notifications) {}

    /**
     * Simpan nilai/feedback. Dosen pengampu saja (dijaga policy di pemanggil).
     * Setiap perubahan dicatat di activity_logs (nilai/feedback lama dan baru, status terbit) dan
     * hanya submission yang sudah diterbitkan yang memicu notifikasi ke mahasiswa.
     */
    public function save(User $lecturer, Submission $submission, float $score, ?string $feedback, bool $publish): array
    {
        $score = round($score, 2);
        $feedback = $feedback === null ? null : trim($feedback);
        $feedback = $feedback === '' ? null : $feedback;

        return DB::transaction(function () use ($lecturer, $submission, $score, $feedback, $publish) {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $oldScore = $locked->score === null ? null : round((float) $locked->score, 2);
            $oldFeedback = $locked->feedback;
            $wasPublished = $locked->grade_published_at !== null;
            $firstPublish = $publish && ! $wasPublished;

            $scoreChanged = $oldScore !== $score;
            $feedbackChanged = $oldFeedback !== $feedback;
            $feedbackAdded = $oldFeedback === null && $feedback !== null;

            if (! $scoreChanged && ! $feedbackChanged && ! $firstPublish) {
                return ['changed' => false];
            }

            $locked->score = $score;
            $locked->feedback = $feedback;
            $locked->graded_by = $lecturer->id;
            $locked->graded_at = now();
            if ($firstPublish) {
                $locked->grade_published_at = now();
            }
            $locked->save();

            // ID log = identitas unik perubahan ini. Log, data, dan notifikasi satu transaksi:
            // gagal di salah satunya membatalkan semuanya.
            $revision = $this->log->record($lecturer, 'submission.graded', $locked, [
                'old_score' => $oldScore, 'new_score' => $score,
                'old_feedback' => $oldFeedback, 'new_feedback' => $feedback,
                'was_published' => $wasPublished, 'published' => $wasPublished || $firstPublish,
            ]);

            if ($firstPublish) {
                $this->notifications->gradePublished($locked);
                if ($locked->feedback !== null) {
                    $this->notifications->feedbackAvailable($locked);
                }
            } elseif ($wasPublished) {
                $feedbackAdded && ! $scoreChanged
                    ? $this->notifications->feedbackAvailable($locked)
                    : $this->notifications->gradeUpdated($locked, $revision->id);
            }

            return [
                'changed' => true, 'submission' => $locked, 'first_publish' => $firstPublish,
                'was_published' => $wasPublished, 'score_changed' => $scoreChanged,
                'feedback_added' => $feedbackAdded, 'revision_id' => $revision->id,
            ];
        });
    }

    /** Terbitkan nilai yang sudah disimpan sebagai draf. */
    public function publish(User $lecturer, Submission $submission): array
    {
        if ($submission->score === null) {
            throw new SubmissionException('Beri nilai terlebih dahulu sebelum menerbitkan.');
        }

        return $this->save($lecturer, $submission, (float) $submission->score, $submission->feedback, true);
    }
}
