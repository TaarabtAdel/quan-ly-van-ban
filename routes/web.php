<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncomingDocumentController;
use App\Http\Controllers\InternalDocumentController;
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
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/report', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/in', [IncomingDocumentController::class, 'index'])->name('in.index');
    Route::post('/create/in', [IncomingDocumentController::class, 'store'])->name('in.store');

    Route::get('/out', [OutgoingDocumentController::class, 'index'])->name('out.index');
    Route::post('/create/out', [OutgoingDocumentController::class, 'store'])->name('out.store');

    Route::get('/internal', [InternalDocumentController::class, 'index'])->name('internal.index');
    Route::post('/create/internal', [InternalDocumentController::class, 'store'])->name('internal.store');

    Route::get('/folder', [ArchiveController::class, 'index'])->name('folder.index');
    Route::post('/create/folder', [ArchiveController::class, 'store'])->name('folder.store');

    Route::get('/loan', [LoanController::class, 'index'])->name('loan.index');
    Route::post('/create/loan', [LoanController::class, 'store'])->name('loan.store');

    Route::get('/form', [TemplateController::class, 'index'])->name('form.index');
    Route::post('/create/form', [TemplateController::class, 'store'])->name('form.store');

    Route::get('/file/{record}/{index}', [AttachmentController::class, 'show'])
        ->whereNumber(['record', 'index'])->name('attachments.show');
    Route::post('/step/{id}/{action}', [WorkflowController::class, 'update'])
        ->whereNumber('id')->name('workflow.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/account', [UserController::class, 'save'])->name('users.save');
    Route::get('/settings', [UserController::class, 'settings'])->name('settings');
    Route::get('/help', [UserController::class, 'help'])->name('help');
});
