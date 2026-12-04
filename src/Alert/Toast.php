<?php

declare(strict_types=1);

namespace Orchid\Alert;

use Illuminate\Session\Store;

/**
 * Class Toast
 */
class Toast extends Alert
{
    /**
     * Toast body to display on the next request.
     */
    public const SESSION_MESSAGE = 'toast_notification.message';

    /**
     * Color name that tells the user the severity of the notification.
     */
    public const SESSION_LEVEL = 'toast_notification.level';

    /**
     * Whether the toast dismisses itself or stays visible until the user closes it.
     */
    public const SESSION_AUTO_HIDE = 'toast_notification.auto_hide';

    /**
     * How many milliseconds the toast stays visible before dismissing itself.
     */
    public const SESSION_DELAY = 'toast_notification.delay';

    /**
     * Create a new flash notifier instance.
     */
    public function __construct(Store $session)
    {
        parent::__construct($session);

        $this->autoHide()->delay();
    }

    /**
     * Set the auto hide option for the toast notification.
     */
    public function autoHide(bool $autoHide = true): static
    {
        $this->session->flash(static::SESSION_AUTO_HIDE, var_export($autoHide, true));

        return $this;
    }

    /**
     * @alias persistent() method
     *
     * Disable the auto hide option for the toast notification.
     */
    public function disableAutoHide(bool $disable = true): static
    {
        return $this->persistent($disable);
    }

    /**
     * Make the toast notification persistent.
     *
     * Disables auto-hide, keeping the notification visible until manually dismissed.
     *
     * @param bool $persistent Whether the toast should remain visible indefinitely.
     */
    public function persistent(bool $persistent = true): static
    {
        return $this->autoHide(! $persistent);
    }

    /**
     * Set the delay option for the toast notification.
     *
     * @param int $delay The delay in milliseconds before hiding the toast.
     */
    public function delay(int $delay = 5000): static
    {
        $this->session->flash(static::SESSION_DELAY, $delay);

        return $this;
    }

    /**
     * Set the toast notification delay in seconds.
     *
     * Converts seconds to milliseconds and applies the delay.
     *
     * @param int $seconds Delay duration in seconds.
     */
    public function seconds(int $seconds): static
    {
        return $this->delay($seconds * 1000);
    }
}
