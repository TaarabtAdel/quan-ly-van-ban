<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncomingDocumentController;
use App\Http\Controllers\InternalDocumentController;
use App\Http\Controllers\LegacyRecordController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\OutgoingDocumentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', [DashboardController::class, 'index'])->name('home');
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');
    Route::get('/tasks/{record}', [TaskController::class, 'show'])->whereNumber('record')->name('tasks.show');
    Route::get('/search/{record}', [SearchController::class, 'show'])->whereNumber('record')->name('search.show');
    Route::get('/report', [ReportController::class, 'index'])->name('reports.index');

    $resources = [
        'in' => ['van-ban-den', IncomingDocumentController::class],
        'out' => ['van-ban-di', OutgoingDocumentController::class],
        'internal' => ['van-ban-noi-bo', InternalDocumentController::class],
        'folder' => ['ho-so-luu-tru', ArchiveController::class],
        'loan' => ['muon-tra-ho-so', LoanController::class],
        'form' => ['bieu-mau', TemplateController::class],
    ];

    foreach ($resources as $kind => [$uri, $controller]) {
        Route::resource($uri, $controller)
            ->only(['index', 'show', 'store'])
            ->parameters([$uri => 'record'])
            ->where(['record' => '[0-9]+'])
            ->names($kind);
    }

    Route::put('/van-ban-den/{record}/tham-khao', [IncomingDocumentController::class, 'bookmark'])
        ->whereNumber('record')->name('in.bookmark');

    Route::get('/{kind}', LegacyRecordController::class)->whereIn('kind', array_keys($resources));

    Route::get('/file/{record}/{index}', [AttachmentController::class, 'show'])
        ->whereNumber(['record', 'index'])->name('attachments.show');
    Route::post('/step/{id}/{action}', [WorkflowController::class, 'update'])
        ->whereNumber('id')->name('workflow.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/account', [UserController::class, 'save'])->name('users.save');
    Route::get('/settings', [UserController::class, 'settings'])->name('settings');
    Route::get('/help', [UserController::class, 'help'])->name('help');
});
