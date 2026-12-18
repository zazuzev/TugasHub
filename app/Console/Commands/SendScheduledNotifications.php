<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class SendScheduledNotifications extends Command
{
    protected $signature = 'tugashub:send-scheduled-notifications';

    protected $description = 'Kirim notifikasi tugas yang baru tersedia dan pengingat deadline (H-24 jam dan H-3 jam)';

    public function handle(NotificationService $notifications): int
    {
        $available = 0;
        $this->openAssignments()
            ->whereNotNull('available_at')
            ->where('available_at', '>', now()->subDay())   // jendela 1 hari; data lama tidak dibanjiri notifikasi
            ->where('deadline', '>', now())
            ->each(function (Assignment $a) use ($notifications, &$available) {
                $available += $notifications->assignmentPublished($a);
            });

        $h24 = 0;
        $this->openAssignments()
            ->where('deadline', '>', now()->addHours(3))->where('deadline', '<=', now()->addHours(24))
            ->each(function (Assignment $a) use ($notifications, &$h24) {
                $h24 += $notifications->remind($a, 'h24');
            });

        $h3 = 0;
        $this->openAssignments()
            ->where('deadline', '>', now())->where('deadline', '<=', now()->addHours(3))
            ->each(function (Assignment $a) use ($notifications, &$h3) {
                $h3 += $notifications->remind($a, 'h3');
            });

        $this->info("Tugas tersedia: {$available}; pengingat H-24: {$h24}; pengingat H-3: {$h3}.");

        return self::SUCCESS;
    }

    /** Tugas terbit, sudah tersedia, pada mata kuliah aktif. */
    private function openAssignments(): Builder
    {
        return Assignment::query()
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->whereHas('course', fn ($c) => $c->where('is_active', true))
            ->with('course.lecturer');
    }
}
