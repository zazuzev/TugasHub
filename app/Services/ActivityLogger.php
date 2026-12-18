<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Mencatat tindakan penting. Jangan pernah mengirim password atau data sensitif ke $metadata. */
class ActivityLogger
{
    /** Mengembalikan baris log; ID-nya dipakai sebagai identitas unik sebuah perubahan (mis. kunci notifikasi). */
    public function record(?User $actor, string $action, ?Model $subject = null, array $metadata = []): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata ?: null,
        ]);
    }

    /** Nama kolom yang berubah pada update terakhir (tanpa nilainya). */
    public function changedFields(Model $model): array
    {
        return array_values(array_diff(array_keys($model->getChanges()), ['updated_at']));
    }
}
