<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aditif: semua kolom nullable, data notifikasi lama tidak berubah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('assignment_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->nullable()->after('assignment_id')->constrained()->cascadeOnDelete();
            // Kunci anti-duplikat per penerima, mis. "reminder.h24:a12:d1767225600:u5".
            $table->string('dedupe_key', 120)->nullable()->unique()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropUnique(['dedupe_key']);
            $table->dropConstrainedForeignId('submission_id');
            $table->dropConstrainedForeignId('assignment_id');
            $table->dropColumn('dedupe_key');
        });
    }
};
