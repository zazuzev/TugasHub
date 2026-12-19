<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\StudyProgramController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Lecturer\AssignmentController as LecturerAssignmentController;
use App\Http\Controllers\Lecturer\CourseController as LecturerCourseController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Lecturer\SubmissionController as LecturerSubmissionController;
use App\Http\Controllers\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\SubmissionController as StudentSubmissionController;
use App\Http\Controllers\SubmissionDownloadController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware(SecurityHeaders::class)->group(function () {
Route::get('/', HomeController::class)->name('home');

// Halaman status Phase 0: hanya untuk lingkungan lokal; selain itu 404 (tidak membocorkan informasi sistem).
Route::get('/status', function () {
    abort_unless(app()->isLocal(), 404);

    try {
        DB::connection()->getPdo();
        $database = true;
    } catch (\Throwable $e) {
        report($e);
        $database = false;
    }

    return view('home', ['database' => $database]);
})->name('status');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Unduhan file pengumpulan: pemilik (mahasiswa) atau dosen pengampu; dicek lagi oleh SubmissionPolicy.
Route::get('submissions/{submission}/download', SubmissionDownloadController::class)
    ->middleware(['auth', EnsureUserHasRole::class.':student,lecturer'])->name('submissions.download');

Route::middleware(['auth', EnsureUserHasRole::class.':student'])
    ->prefix('student')->name('student.')->group(function () {
        Route::get('dashboard', StudentDashboardController::class)->name('dashboard');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1,password')->name('profile.password');
        Route::get('courses', [StudentCourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [StudentCourseController::class, 'show'])->name('courses.show');
        Route::get('assignments', [StudentAssignmentController::class, 'index'])->name('assignments.index');
        Route::get('assignments/{assignment}', [StudentAssignmentController::class, 'show'])->name('assignments.show');
        Route::get('assignments/{assignment}/submit', [StudentSubmissionController::class, 'create'])->name('submissions.create');
        Route::post('assignments/{assignment}/submit', [StudentSubmissionController::class, 'store'])->middleware('throttle:20,1,upload')->name('submissions.store');
        Route::get('submissions', [StudentSubmissionController::class, 'index'])->name('submissions.index');
        Route::get('submissions/{submission}', [StudentSubmissionController::class, 'show'])->name('submissions.show');
        Route::get('notifications', [StudentNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [StudentNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('notifications/{notification}', [StudentNotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
    });

Route::middleware(['auth', EnsureUserHasRole::class.':lecturer'])
    ->prefix('lecturer')->name('lecturer.')->group(function () {
        Route::get('dashboard', LecturerDashboardController::class)->name('dashboard');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1,password')->name('profile.password');
        Route::get('courses', [LecturerCourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [LecturerCourseController::class, 'show'])->name('courses.show');

        Route::resource('assignments', LecturerAssignmentController::class)->except(['show', 'destroy']);
        Route::patch('assignments/{assignment}/publish', [LecturerAssignmentController::class, 'publish'])->name('assignments.publish');
        Route::patch('assignments/{assignment}/archive', [LecturerAssignmentController::class, 'archive'])->name('assignments.archive');

        Route::get('assignments/{assignment}/submissions', [LecturerSubmissionController::class, 'index'])->name('assignments.submissions');
        Route::get('submissions/{submission}/grade', [LecturerSubmissionController::class, 'edit'])->name('submissions.grade');
        Route::put('submissions/{submission}/grade', [LecturerSubmissionController::class, 'update'])->middleware('throttle:60,1,grade')->name('submissions.grade.update');
        Route::patch('submissions/{submission}/publish', [LecturerSubmissionController::class, 'publish'])->middleware('throttle:60,1,grade')->name('submissions.publish');
    });

Route::middleware(['auth', EnsureUserHasRole::class.':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard');

        Route::resource('faculties', FacultyController::class)->except('show');
        Route::resource('study-programs', StudyProgramController::class)->except('show')
            ->parameters(['study-programs' => 'studyProgram']);
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
        Route::resource('courses', AdminCourseController::class)->except(['show', 'destroy']);
        Route::patch('courses/{course}/status', [AdminCourseController::class, 'toggleStatus'])->name('courses.status');

        Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('enrollments/{course}', [EnrollmentController::class, 'show'])->name('enrollments.show');
        Route::post('enrollments/{course}', [EnrollmentController::class, 'store'])->name('enrollments.store');
        Route::delete('enrollments/{course}/students/{student}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');
    });
});
