<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('course_code', 20);
            $table->string('course_name');
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->string('semester', 20);
            $table->string('academic_year', 9);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Asumsi: kode mata kuliah yang sama boleh dibuka lagi di semester/tahun ajaran lain.
            $table->unique(['course_code', 'semester', 'academic_year']);
        });

        Schema::create('course_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['course_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_members');
        Schema::dropIfExists('courses');
    }
};
