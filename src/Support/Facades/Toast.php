<?php

declare(strict_types=1);

namespace Orchid\Support\Facades;

use Illuminate\Support\Facades\Facade;
use Orchid\Alert\Toast as ToastClass;

/**
 * Facade to create Toast notifications.
 *
 * @method static ToastClass info(string $message)           Fires an info Toast notification with a message.
 * @method static ToastClass success(string $message)        Show a success toast with the message.
 * @method static ToastClass error(string $message)          Fires an error Toast notification with a message.
 * @method static ToastClass warning(string $message)        Show a warning toast with the message.
 * @method static bool       check()                         Check whether any toasts were fired.
 * @method static ToastClass autoHide(bool $autoHide = true) Control whether toasts hide automatically.
 * @method static ToastClass delay(int $delay = 5000)        Set the delay in milliseconds before hiding.
 * @method static ToastClass withoutEscaping()               Disable HTML escaping in toast messages.
 *
 * @mixin ToastClass
 */
class Toast extends Facade
{
    /**
     * Initiate a mock expectation on the facade.
     *
     * @return mixed
     */
    protected static function getFacadeAccessor()
    {
        return ToastClass::class;
    }
}
