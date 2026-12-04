<?php

namespace Orchid\Platform\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;
use Orchid\Platform\Notifications\DashboardMessage;
use Orchid\Platform\Notifications\OrchidMessage;
use Orchid\Support\Facades\Toast;

/**
 * Handles user notifications.
 */
class NotificationController extends Controller
{
    /**
     * The database column containing the notification type.
     */
    private const string TYPE_COLUMN = 'type';

    /**
     * Display latest user notifications.
     *
     * @return View
     */
    public function index(Request $request)
    {
        /** @var Collection|DatabaseNotification[] $notifications */
        $notifications = $request->user()
            ->notifications()
            ->whereIn(self::TYPE_COLUMN, [OrchidMessage::class, DashboardMessage::class])
            ->cursorPaginate();

        return view('orchid::partials.notification.notification', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a notification as read and redirect.
     *
     * @return RedirectResponse
     */
    public function markAsRead(string $id, Request $request)
    {
        /** @var DatabaseNotification $notification */
        $notification = $request->user()
            ->notifications()
            ->whereIn(self::TYPE_COLUMN, [OrchidMessage::class, DashboardMessage::class])
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        $redirectUrl = $notification->data['action'] ?? url()->previous();

        return redirect($redirectUrl);
    }

    /**
     * Mark all user notifications as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->whereIn(self::TYPE_COLUMN, [OrchidMessage::class, DashboardMessage::class])
            ->update(['read_at' => now()]);

        Toast::info(__('All messages have been read.'));

        return back();
    }

    /**
     * Get the count of unread user notifications for dashboard and Orchid messages.
     *
     * @return array{total: int}
     */
    public function unreadCount(Request $request): array
    {
        $total = $request->user()
            ->unreadNotifications()
            ->whereIn(self::TYPE_COLUMN, [OrchidMessage::class, DashboardMessage::class])
            ->count();

        return [
            'total' => $total,
        ];
    }
}
