<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_is_localised(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke beranda');
    }

    public function test_403_page_is_localised_and_does_not_leak_details(): void
    {
        $this->actingAs(User::factory()->student()->create())->get(route('admin.users.index'))
            ->assertForbidden()->assertSee('Akses ditolak')->assertDontSee('EnsureUserHasRole');
    }

    public function test_419_page_is_localised(): void
    {
        $this->app['env'] = 'local';

        $this->post('/login', [])->assertStatus(419)->assertSee('Sesi berakhir');
    }

    public function test_500_page_is_localised_and_hides_the_exception(): void
    {
        config(['app.debug' => false]);
        Route::get('/_uji-kesalahan', fn () => throw new \RuntimeException('rahasia-internal'));

        $this->get('/_uji-kesalahan')->assertStatus(500)
            ->assertSee('Terjadi kesalahan')->assertDontSee('rahasia-internal')->assertDontSee('RuntimeException');
    }

    public function test_error_pages_do_not_depend_on_vite_assets(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString('TugasHub', $html);
            $this->assertStringNotContainsString('/build/assets', $html);
        }
    }
}
