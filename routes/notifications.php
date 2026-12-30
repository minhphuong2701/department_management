<?php

use App\Http\Controllers\Notification\NotificationController;
use Illuminate\Support\Facades\Route;

/**
 * Tuyến đường thông báo cá nhân và nhắc hạn (FR-40, FR-41, FR-55..FR-57).
 *
 * Bảo vệ bởi middleware auth và account.active để chặn tài khoản bị khóa,
 * phiên hết hiệu lực hoặc chưa đổi mật khẩu tạm.
 */
Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
});
