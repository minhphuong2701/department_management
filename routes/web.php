<?php

use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (AuthenticationService $authenticationService): RedirectResponse {
    $user = auth()->user();

    if ($user instanceof User) {
        return redirect()->to($authenticationService->resolvePostLoginUrl($user));
    }

    return redirect()->route('login');
});

if (app()->environment('local')) {
    Route::view('/layout-preview', 'dev.ui-preview')->name('dev.layout-preview');
    Route::view('/guest-layout-preview', 'dev.guest-preview')->name('dev.guest-layout-preview');
}
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/organization.php';
require __DIR__.'/department-tasks.php';
require __DIR__.'/tasks.php';
require __DIR__.'/meetings.php';
require __DIR__.'/notifications.php';
require __DIR__.'/dashboard.php';
