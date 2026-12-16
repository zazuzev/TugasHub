<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    // lecturer_id hanya diisi dari form admin yang sudah divalidasi (Phase 2).
    protected $fillable = [
        'course_code', 'course_name', 'lecturer_id', 'semester', 'academic_year', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_members', 'course_id', 'student_id')
            ->withPivot('joined_at');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}
