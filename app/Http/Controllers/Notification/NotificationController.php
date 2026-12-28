<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Display the authenticated user's personal notifications list (FR-41).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'unread' ? 'unread' : 'all';

        $notifications = Notification::query()
            ->forUser($user)
            ->when($tab === 'unread', static fn ($query) => $query->unread())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = $this->notificationService->unreadCountFor($user);

        return view('notifications.index', [
            'notifications' => $notifications,
            'tab' => $tab,
            'unreadCount' => $unreadCount,
        ]);
    }
}
