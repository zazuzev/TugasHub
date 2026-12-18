<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    // user_id, rujukan, dan dedupe_key hanya ditulis oleh NotificationService.
    protected $fillable = ['title', 'message', 'type'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /** Tujuan notifikasi untuk mahasiswa; akses tetap diperiksa oleh policy halaman tujuan. */
    public function url(): ?string
    {
        if ($this->submission_id) {
            return route('student.submissions.show', $this->submission_id);
        }
        if ($this->assignment_id) {
            return route('student.assignments.show', $this->assignment_id);
        }

        return null;
    }
}
