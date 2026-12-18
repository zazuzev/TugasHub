<?php

namespace App\Services;

use App\Exceptions\SubmissionException;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmissionService
{
    public function __construct(
        private SubmissionFileInspector $inspector,
        private ActivityLogger $log,
        private NotificationService $notifications,
    ) {}

    public function existingFor(User $student, Assignment $assignment): ?Submission
    {
        return Submission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();
    }

    /**
     * Alasan pengumpulan ditolak, atau null jika boleh. Pengumpulan pertama selalu boleh
     * (terlambat hanya ditandai). Mengganti file: hanya bila tugas mengizinkan, sebelum deadline,
     * dan belum dinilai. Dipakai untuk tampilan dan penegakan di server.
     */
    public function denyReason(Assignment $assignment, ?Submission $existing, ?Carbon $now = null): ?string
    {
        if (! $existing) {
            return null;
        }
        if (! $assignment->allow_resubmission) {
            return 'Tugas ini tidak mengizinkan pengumpulan ulang.';
        }
        if (($now ?? now())->gt($assignment->deadline)) {
            return 'Pengumpulan ulang hanya diizinkan sebelum deadline.';
        }
        if ($existing->graded_at !== null) {
            return 'Tugas sudah dinilai dan tidak dapat diganti.';
        }

        return null;
    }

    public function submit(User $student, Assignment $assignment, UploadedFile $file): Submission
    {
        $now = now();
        $extension = $this->inspector->extensionOf($file);
        $stored = Str::uuid().'.'.$extension;
        $directory = "submissions/{$assignment->id}/{$student->id}";
        $disk = Storage::disk('local');

        // File baru disimpan lebih dulu; file lama baru dihapus setelah database berhasil diperbarui.
        $path = $disk->putFileAs($directory, $file, $stored);
        if (! $path) {
            throw new SubmissionException('File gagal disimpan. Silakan coba lagi.');
        }

        $oldPath = null;
        try {
            $submission = DB::transaction(function () use ($student, $assignment, $file, $extension, $stored, $path, $now, &$oldPath) {
                $existing = Submission::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)->lockForUpdate()->first();

                if ($reason = $this->denyReason($assignment, $existing, $now)) {
                    throw new SubmissionException($reason);
                }

                $oldPath = $existing?->file_path;
                $submission = $existing ?? new Submission;
                $submission->assignment_id = $assignment->id;
                $submission->student_id = $student->id;
                $submission->fill([
                    'stored_filename' => $stored,
                    'original_filename' => $this->inspector->displayName($file),
                    'file_path' => $path,
                    'mime_type' => $this->inspector->canonicalMime($extension),
                    'file_size' => $file->getSize(),
                    'submitted_at' => $now,
                    'is_late' => $now->gt($assignment->deadline),   // ditentukan server
                ]);
                $submission->save();

                // Log (ID = identitas unik pengumpulan/penggantian ini) dan notifikasi satu transaksi dengan datanya.
                $revision = $this->log->record($student, $submission->wasRecentlyCreated ? 'submission.created' : 'submission.replaced', $submission, [
                    'assignment_id' => $assignment->id, 'is_late' => $submission->is_late, 'size' => $submission->file_size,
                ]);
                $this->notifications->submissionReceived($student, $submission, $revision->id);

                return $submission;
            });
        } catch (\Throwable $e) {
            $disk->delete($path);

            if ($e instanceof UniqueConstraintViolationException) {
                throw new SubmissionException('Pengumpulan Anda sudah tercatat. Muat ulang halaman.');
            }

            throw $e;
        }

        if ($oldPath && $oldPath !== $path) {
            try {
                $disk->delete($oldPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $submission;
    }
}
