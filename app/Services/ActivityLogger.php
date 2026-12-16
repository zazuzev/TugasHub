<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Mencatat tindakan penting. Jangan pernah mengirim password atau data sensitif ke $metadata. */
class ActivityLogger
{
    public function record(?User $actor, string $action, ?Model $subject = null, array $metadata = []): void
    {
        ActivityLog::create([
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
