<?php

declare(strict_types=1);

namespace Orchid\Platform\Components;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Orchid\Platform\Models\User;
use Orchid\Platform\Notifications\DashboardMessage;
use Orchid\Platform\Notifications\OrchidMessage;

class Notification extends Component
{
    /**
     * Maximum notification count shown before using an overflow indicator.
     */
    private const int COUNT_INDICATOR_THRESHOLD = 10;

    /**
     * User whose notifications the dashboard will show, if authenticated.
     *
     * @var User|null
     */
    public $user;

    /**
     * Create a new component instance.
     */
    public function __construct(Guard $guard)
    {
        $this->user = $guard->user();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View
     */
    public function render()
    {
        $unreadCount = $this->user
            ->unreadNotifications()
            ->whereIn('type', [OrchidMessage::class, DashboardMessage::class])
            ->reorder()
            ->limit(self::COUNT_INDICATOR_THRESHOLD)
            ->pluck('id')
            ->count();

        return view('orchid::components.notification', [
            'unreadCount' => $unreadCount,
        ]);
    }

    /**
     * Determine if the component should be rendered.
     */
    public function shouldRender(): bool
    {
        return config('orchid.notifications.enabled', true);
    }
}
