<?php

use App\Http\Controllers\Auth\StudentAuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\PublicationController;
use Illuminate\Support\Facades\Route;

// Public catalog and publication pages.
Route::get('/', [PublicationController::class, 'index'])->name('home');
Route::get('/search', [PublicationController::class, 'search'])->name('search');
Route::get('/topic/{slug}', [PublicationController::class, 'search'])->name('topic.show');
Route::get('/publication/{publication}/file/{file}/download', [PublicationController::class, 'downloadFile'])
    ->name('publications.files.download');
Route::get('/publication/{publication}', [PublicationController::class, 'show'])->name('publications.show');
Route::get('/publication/{publication}/read', [DocumentController::class, 'publicationViewer'])
    ->name('publications.viewer');
Route::get('/dokumen/{file}', [FileAccessController::class, 'show'])->name('file.akses');
Route::get('/document/{file}/stream', [DocumentController::class, 'stream'])->name('document.stream');

// Student authentication. All password attempts are rate limited.
Route::middleware('guest')->group(function (): void {
    Route::get('/student/login', [StudentAuthController::class, 'showLoginForm'])->name('student.login');
    Route::post('/student/login', [StudentAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('student.login.submit');
    Route::get('/student/register', [StudentAuthController::class, 'showRegisterForm'])->name('student.register');
    Route::post('/student/register', [StudentAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('student.register.submit');

    // Backward-compatible URLs. GET requests point to the canonical paths;
    // POST aliases retain the same controller, validation, CSRF, and throttling.
    Route::get('/login', fn () => redirect()->route('student.login'))->name('login');
    Route::post('/login', [StudentAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/mahasiswa/login', fn () => redirect()->route('student.login'));
    Route::post('/mahasiswa/login', [StudentAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/register', fn () => redirect()->route('student.register'))->name('register');
    Route::post('/register', [StudentAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/mahasiswa/register', fn () => redirect()->route('student.register'));
    Route::post('/mahasiswa/register', [StudentAuthController::class, 'register'])
        ->middleware('throttle:5,1');

    // Filament owns administrator authentication at /admin/login.
    Route::get('/admin-login', fn () => redirect('/admin/login'));
});

Route::post('/student/logout', [StudentAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('student.logout');
Route::post('/mahasiswa/logout', [StudentAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [StudentAuthController::class, 'dashboard'])->name('student.dashboard');
    Route::post('/dashboard/profile', [StudentAuthController::class, 'updateProfile'])->name('student.profile.update');
    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/bookmarks', BookmarkController::class)->name('bookmarks.toggle');
    Route::post('/topics/{topic}/preference', [BookmarkController::class, 'preference'])->name('topics.preference');
});
