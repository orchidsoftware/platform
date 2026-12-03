<?php

namespace Orchid\Platform\Http\Controllers;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;
use Orchid\Platform\Models\User;
use Orchid\Platform\Notifications\DashboardMessage;
use Orchid\Platform\Notifications\OrchidMessage;
use Orchid\Support\Facades\Toast;

/**
 * Handles user notifications.
 */
class NotificationController extends Controller
{
    /**
     * Display latest user notifications.
     *
     * @return View
     */
    public function index(Request $request)
    {
        /** @var Collection|DatabaseNotification[] $notifications */
        $notifications = $this->authenticatedUser($request)
            ->notifications()
            ->whereIn('type', [OrchidMessage::class, DashboardMessage::class])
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
        $notification = $this->authenticatedUser($request)
            ->notifications()
            ->whereIn('type', [OrchidMessage::class, DashboardMessage::class])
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
        $this->authenticatedUser($request)
            ->unreadNotifications()
            ->whereIn('type', [OrchidMessage::class, DashboardMessage::class])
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
        $total = $this->authenticatedUser($request)
            ->unreadNotifications()
            ->whereIn('type', [OrchidMessage::class, DashboardMessage::class])
            ->count();

        return [
            'total' => $total,
        ];
    }

    /** @return User */
    private function authenticatedUser(Request $request)
    {
        return $request->user() ?? throw new AuthenticationException;
    }
}
