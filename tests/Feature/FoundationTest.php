<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_status_page_renders(): void
    {
        $this->withoutVite();

        $this->get('/status')
            ->assertOk()
            ->assertSee('TugasHub')
            ->assertSee('Fondasi aplikasi berjalan');
    }

    public function test_database_status_is_hidden_outside_local(): void
    {
        $this->withoutVite();

        $this->get('/status')->assertDontSee('Database');
    }

    public function test_timezone_is_configured(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
    }

    public function test_default_disk_is_private(): void
    {
        $this->assertSame('local', config('filesystems.default'));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        $this->assertFalse((bool) config('filesystems.disks.local.serve', false));
    }
}
