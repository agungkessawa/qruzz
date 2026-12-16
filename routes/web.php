<?php

use App\Http\Controllers\CourseClassController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GameResultExportController;
use App\Http\Controllers\LiveGameHostController;
use App\Http\Controllers\LiveGamePlayerController;
use App\Http\Controllers\LiveGameProjectorController;
use App\Http\Controllers\QuizQuestionController;
use App\Http\Controllers\QuizTemplateController;
use App\Http\Controllers\RosterImportController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [StaffSessionController::class, 'create'])->name('login');
    Route::post('/login', [StaffSessionController::class, 'store'])
        ->middleware('throttle:staff-login')->name('login.store');
});

Route::post('/logout', [StaffSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin/live-games')->name('live-games.host.')->middleware(['auth', 'can:manage-live-games'])->group(function (): void {
    Route::get('/create', [LiveGameHostController::class, 'create'])->name('create');
    Route::get('/history', [LiveGameHostController::class, 'history'])->name('history');
    Route::post('/', [LiveGameHostController::class, 'store'])->name('store');
    Route::prefix('{game}')->where(['game' => '[0-9]+'])->middleware('can:host-live-game,game')->group(function (): void {
        Route::get('/', [LiveGameHostController::class, 'show'])->name('show');
        Route::get('/state', [LiveGameHostController::class, 'state'])->name('state');
        Route::get('/results', [LiveGameHostController::class, 'results'])->name('results');
        Route::get('/results.xlsx', [GameResultExportController::class, 'gameDownload'])->name('export');
        Route::post('/actions', [LiveGameHostController::class, 'update'])->name('update');
        Route::post('/participants/{participant}', [LiveGameHostController::class, 'participant'])->whereNumber('participant')->name('participant');
    });
});

Route::prefix('join/{game:join_code}')->where(['game' => '[0-9A-HJKMNP-TV-Z]{26}'])->name('live-games.')->group(function (): void {
    Route::get('/', [LiveGamePlayerController::class, 'joinPage'])->name('join');
    Route::post('/', [LiveGamePlayerController::class, 'join'])->middleware('throttle:live-game-join')->name('join.store');
    Route::get('/play', [LiveGamePlayerController::class, 'show'])->name('player.show');
    Route::get('/state', [LiveGamePlayerController::class, 'state'])->name('player.state');
    Route::get('/image', [LiveGamePlayerController::class, 'image'])->name('player.image');
    Route::post('/answer', [LiveGamePlayerController::class, 'answer'])->name('player.answer');
});

Route::prefix('project/{game:projector_code}')->where(['game' => '[a-zA-Z0-9]{32}'])->name('live-games.projector.')->group(function (): void {
    Route::get('/', [LiveGameProjectorController::class, 'show'])->name('show');
    Route::get('/state', [LiveGameProjectorController::class, 'state'])->name('state');
    Route::get('/image', [LiveGameProjectorController::class, 'image'])->name('image');
});

Route::prefix('admin')->middleware(['auth', 'can:manage-quizzes'])->scopeBindings()->group(function (): void {
    Route::resource('quizzes', QuizTemplateController::class);
    Route::patch('quizzes/{quiz}/restore', [QuizTemplateController::class, 'restore'])
        ->withTrashed()->name('quizzes.restore');
    Route::resource('quizzes.questions', QuizQuestionController::class)->except(['index', 'show']);
    Route::patch('quizzes/{quiz}/questions/{question}/position', [QuizQuestionController::class, 'move'])->name('quizzes.questions.move');
    Route::get('quizzes/{quiz}/questions/{question}/image', [QuizQuestionController::class, 'image'])->name('quizzes.questions.image');
});

Route::prefix('admin')->middleware(['auth', 'can:manage-rosters'])->group(function (): void {
    Route::get('roster-import', [RosterImportController::class, 'create'])->name('roster-import.create');
    Route::post('roster-import', [RosterImportController::class, 'store'])->name('roster-import.store');
    Route::get('roster-import/{token}', [RosterImportController::class, 'show'])->whereUuid('token')->name('roster-import.show');
    Route::post('roster-import/{token}', [RosterImportController::class, 'confirm'])->whereUuid('token')->name('roster-import.confirm');
    Route::delete('roster-import/{token}', [RosterImportController::class, 'destroy'])->whereUuid('token')->name('roster-import.destroy');

    Route::resource('classes', CourseClassController::class)->parameters(['classes' => 'courseClass']);
    Route::get('classes/{courseClass}/results', [GameResultExportController::class, 'classReport'])
        ->withTrashed()->name('classes.results.show');
    Route::get('classes/{courseClass}/results.xlsx', [GameResultExportController::class, 'classDownload'])
        ->withTrashed()->name('classes.results.export');
    Route::resource('students', StudentController::class)->except('show');
    Route::patch('classes/{courseClass}/restore', [CourseClassController::class, 'restore'])
        ->withTrashed()->name('classes.restore');
    Route::patch('students/{student}/restore', [StudentController::class, 'restore'])
        ->withTrashed()->name('students.restore');
    Route::post('classes/{courseClass}/enrollments', [EnrollmentController::class, 'store'])
        ->name('classes.enrollments.store');
    Route::delete('classes/{courseClass}/enrollments/{student}', [EnrollmentController::class, 'destroy'])
        ->name('classes.enrollments.destroy');
});
