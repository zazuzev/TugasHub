<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Halaman status Phase 0 (dipindah dari '/').
Route::get('/status', function () {
    $database = null;

    if (app()->isLocal()) {
        try {
            DB::connection()->getPdo();
            $database = true;
        } catch (\Throwable $e) {
            report($e);
            $database = false;
        }
    }

    return view('home', ['database' => $database]);
})->name('status');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureUserHasRole::class.':student'])
    ->prefix('student')->name('student.')->group(function () {
        Route::get('dashboard', StudentDashboardController::class)->name('dashboard');
    });

Route::middleware(['auth', EnsureUserHasRole::class.':lecturer'])
    ->prefix('lecturer')->name('lecturer.')->group(function () {
        Route::get('dashboard', LecturerDashboardController::class)->name('dashboard');
    });

Route::middleware(['auth', EnsureUserHasRole::class.':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    });
