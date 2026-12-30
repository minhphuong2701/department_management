<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

/**
 * Authentication routes (FR-01, FR-05, FR-06).
 *
 * Owner: TV1 (System Foundation).
 * Scope: Login, logout, forced & voluntary password change, and authenticated fallback landing.
 * Loaded by routes/web.php within the default web middleware group.
 */
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('account.active')->group(function (): void {
        Route::get('/home', [LoginController::class, 'home'])->name('home');
        Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::patch('/password', [PasswordController::class, 'update'])->name('password.update');
        Route::get('/password/change-required', [LoginController::class, 'passwordNotice'])->name('password.notice');
    });
});
