<?php

use App\Http\Controllers\Admin\AchievementRequestController;
use App\Http\Controllers\Admin\AngkatanController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\ClubController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\SummaryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AchievementController as StudentAchievementController;
use App\Http\Controllers\Student\HomeController;
use App\Http\Controllers\Student\TrainingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'must_change'])->group(function () {
    Route::get('/password/change', [ForcePasswordController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [ForcePasswordController::class, 'update'])->name('password.change.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        $user = auth()->user();

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return $user->isAdmin()
            ? redirect()->route('admin.summary')
            : redirect()->route('student.home');
    })->name('home');

    Route::middleware(['password.not_required'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    });

    Route::middleware(['password.not_required', 'role:admin'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', fn () => redirect()->route('admin.summary'))->name('dashboard');
            Route::get('/summary', [SummaryController::class, 'index'])->name('summary');
            Route::get('/summary/export', [SummaryController::class, 'exportRanking'])->name('summary.export');

            Route::get('/angkatans', [AngkatanController::class, 'index'])->name('angkatans.index');
            Route::post('/angkatans', [AngkatanController::class, 'store'])->name('angkatans.store');
            Route::get('/angkatans/{angkatan}/edit', [AngkatanController::class, 'edit'])->name('angkatans.edit');
            Route::put('/angkatans/{angkatan}', [AngkatanController::class, 'update'])->name('angkatans.update');
            Route::delete('/angkatans/{angkatan}', [AngkatanController::class, 'destroy'])->name('angkatans.destroy');

            Route::post('/clubs', [ClubController::class, 'store'])->name('clubs.store');
            Route::get('/clubs/{club}/edit', [ClubController::class, 'edit'])->name('clubs.edit');
            Route::put('/clubs/{club}', [ClubController::class, 'update'])->name('clubs.update');
            Route::delete('/clubs/{club}', [ClubController::class, 'destroy'])->name('clubs.destroy');

            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/bulk', [UserController::class, 'createBulk'])->name('users.bulk.create');
            Route::post('/users/bulk', [UserController::class, 'storeBulk'])->name('users.bulk.store');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');

            Route::get('/events', [EventController::class, 'index'])->name('events.index');
            Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
            Route::post('/events', [EventController::class, 'store'])->name('events.store');
            Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
            Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
            Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
            Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
            Route::post('/events/{event}/clock-in', [EventController::class, 'toggleClockIn'])->name('events.clock-in');
            Route::post('/events/{event}/clock-out', [EventController::class, 'toggleClockOut'])->name('events.clock-out');
            Route::post('/events/{event}/questions', [QuestionController::class, 'store'])->name('events.questions.store');
            Route::post('/events/{event}/questions/shuffle', [QuestionController::class, 'shuffle'])->name('events.questions.shuffle');
            Route::delete('/events/{event}/questions/{question}', [QuestionController::class, 'destroy'])->name('events.questions.destroy');

            Route::get('/requests', [AchievementRequestController::class, 'index'])->name('requests.index');
            Route::put('/requests/{achievement}', [AchievementRequestController::class, 'update'])->name('requests.update');
            Route::post('/requests/{achievement}/accept', [AchievementRequestController::class, 'accept'])->name('requests.accept');
            Route::post('/requests/{achievement}/reject', [AchievementRequestController::class, 'reject'])->name('requests.reject');
            Route::get('/achievements/{achievement}/proof', [AchievementRequestController::class, 'proof'])->name('achievements.proof');

            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
            Route::get('/attendance/{user}', [AttendanceController::class, 'show'])->name('attendance.show');
        });

    Route::middleware(['password.not_required', 'role:student'])
        ->prefix('student')
        ->name('student.')
        ->group(function () {
            Route::get('/home', [HomeController::class, 'index'])->name('home');
            Route::get('/dashboard', fn () => redirect()->route('student.home'))->name('dashboard');

            Route::get('/achievements', [StudentAchievementController::class, 'index'])->name('achievements.index');
            Route::get('/achievements/create', [StudentAchievementController::class, 'create'])->name('achievements.create');
            Route::post('/achievements', [StudentAchievementController::class, 'store'])->name('achievements.store');
            Route::get('/achievements/{achievement}/edit', [StudentAchievementController::class, 'edit'])->name('achievements.edit');
            Route::put('/achievements/{achievement}', [StudentAchievementController::class, 'update'])->name('achievements.update');
            Route::get('/achievements/{achievement}/proof', [StudentAchievementController::class, 'proof'])->name('achievements.proof');

            Route::get('/trainings', [TrainingController::class, 'index'])->name('trainings.index');
            Route::get('/trainings/{event}', [TrainingController::class, 'show'])->name('trainings.show');
            Route::post('/trainings/{event}/clock-in', [TrainingController::class, 'clockIn'])->name('trainings.clock-in');
            Route::post('/trainings/{event}/pre-test', [TrainingController::class, 'submitPreTest'])->name('trainings.pre-test');
            Route::post('/trainings/{event}/post-test', [TrainingController::class, 'submitPostTest'])->name('trainings.post-test');
            Route::post('/trainings/{event}/feedback', [TrainingController::class, 'submitFeedback'])->name('trainings.feedback');
            Route::get('/trainings/{event}/clock-out', [TrainingController::class, 'clockOut'])->name('trainings.clock-out');
            Route::post('/trainings/{event}/clock-out', [TrainingController::class, 'submitClockOut'])->name('trainings.clock-out.store');
        });
});