<?php

use App\Http\Controllers\Notification\NotificationController;
use Illuminate\Support\Facades\Route;

/**
 * Notification & Deadline Reminder routes (FR-40, FR-41, FR-55 to FR-57).
 *
 * Owner: TV6 (Notifications & Deadline Reminders).
 * Scope: Personal notifications list, unread counts, and mark-as-read actions.
 * Loaded by routes/web.php within the default web middleware group.
 */
Route::middleware('auth')->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
});
