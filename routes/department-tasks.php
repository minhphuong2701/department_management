<?php

use App\Http\Controllers\Task\DepartmentTaskController;
use Illuminate\Support\Facades\Route;

/**
 * Department Task routes (FR-19 to FR-23).
 *
 * Owner: TV3 (Department Tasks).
 * Scope: Director task assignment, mandatory Manager acceptance, progress tracking, reports, and Director confirmation.
 * Loaded by routes/web.php within the default web middleware group.
 */
Route::middleware(['auth', 'account.active', 'role:DIRECTOR,MANAGER'])
    ->prefix('department-tasks')
    ->name('department-tasks.')
    ->group(function (): void {
        Route::get('/', [DepartmentTaskController::class, 'index'])->name('index');

        Route::middleware(['role:DIRECTOR'])->group(function (): void {
            Route::get('/create', [DepartmentTaskController::class, 'create'])->name('create');
            Route::post('/', [DepartmentTaskController::class, 'store'])->name('store');
        });

        Route::get('/{departmentTask}', [DepartmentTaskController::class, 'show'])->name('show');

        Route::post('/{departmentTask}/accept', [DepartmentTaskController::class, 'accept'])
            ->middleware(['role:MANAGER'])
            ->name('accept');
    });
