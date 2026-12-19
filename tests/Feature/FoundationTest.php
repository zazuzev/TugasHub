<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_status_page_renders_in_local_environment(): void
    {
        $this->withoutVite();
        $this->app['env'] = 'local';

        $this->get('/status')
            ->assertOk()
            ->assertSee('TugasHub')
            ->assertSee('Fondasi aplikasi berjalan');
    }

    public function test_status_page_is_not_available_outside_local(): void
    {
        foreach (['testing', 'production'] as $environment) {
            $this->app['env'] = $environment;

            $this->get('/status')->assertNotFound()->assertDontSee('Database')->assertDontSee('Fondasi aplikasi');
        }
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
