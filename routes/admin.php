<?php

use App\Http\Controllers\Admin\AccountController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'account.active', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/accounts', [AccountController::class, 'index'])
            ->name('accounts.index');
    });
