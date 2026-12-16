<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    public const DEFAULT_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip'];

    // course_id dan lecturer_id sengaja tidak mass-assignable: diturunkan dari relasi di server.
    protected $fillable = [
        'title', 'description', 'available_at', 'deadline', 'max_file_size_kb',
        'allowed_extensions', 'allow_resubmission', 'status',
    ];

    protected $attributes = [
        'max_file_size_kb' => 10240,
        'allow_resubmission' => true,
        'status' => 'draft',
        'allowed_extensions' => '["pdf","doc","docx","ppt","pptx","xls","xlsx","zip"]',
    ];

    protected function casts(): array
    {
        return [
            'available_at' => 'datetime',
            'deadline' => 'datetime',
            'allowed_extensions' => 'array',
            'allow_resubmission' => 'boolean',
            'status' => AssignmentStatus::class,
        ];
    }

    /**
     * Satu-satunya definisi "tugas yang boleh dilihat mahasiswa": terbit, sudah tersedia,
     * mata kuliah aktif, dan mahasiswa terdaftar. Dipakai oleh daftar, detail, dan policy.
     */
    public function scopeVisibleToStudent(Builder $query, User $student): Builder
    {
        return $query->where('status', AssignmentStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->whereHas('course', fn (Builder $course) => $course->where('is_active', true)
                ->whereHas('students', fn (Builder $users) => $users->where('users.id', $student->id)));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
