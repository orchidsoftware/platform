<?php

declare(strict_types=1);

namespace Orchid\Access;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class Impersonation
{
    // The name of the session variable where the original authenticated user ID is stored
    /**
     * Session key storing the original user during impersonation.
     */
    public const SESSION_NAME = 'orchid:impersonation_original_user';

    /**
     * Changes the current authenticated user to the given user.
     *
     * @param Authenticatable $user The user to switch to
     */
    public static function loginAs(Authenticatable $user): void
    {
        $guard = self::getAuth();
        $alreadyImpersonating = session()->has(self::SESSION_NAME);

        if (! $alreadyImpersonating) {
            session()->put(self::SESSION_NAME, $guard->id());
        }

        if ($guard->loginUsingId($user->getAuthIdentifier()) === false && ! $alreadyImpersonating) {
            session()->forget(self::SESSION_NAME);
        }
    }

    /**
     * Restores the previous session, before the user was changed.
     */
    public static function logout(): void
    {
        $guard = self::getAuth();

        // Retrieve the original authenticated user ID from the session
        $id = session()->pull(self::SESSION_NAME);

        // Log in the original authenticated user
        $guard->loginUsingId($id);
    }

    /**
     * Checks if there has been a user switch.
     */
    public static function isSwitch(): bool
    {
        // Start the session if it hasn't been started yet
        if (! session()->isStarted()) {
            session()->start();
        }

        // Check if the original authenticated user ID has been stored in the session
        return session()->has(self::SESSION_NAME);
    }

    /**
     * Check if the current user is impersonated.
     *
     * @alias static bool isSwitch()
     */
    public static function isImpersonating(): bool
    {
        return self::isSwitch();
    }

    /**
     * Returns the authentication guard.
     */
    protected static function getAuth(): SessionGuard
    {
        $guard = Auth::guard(config('orchid.guard'));

        if (! $guard instanceof SessionGuard) {
            throw new InvalidArgumentException('Impersonation requires a session guard.');
        }

        return $guard;
    }

    /**
     * Returns the impersonator (the original authenticated user), if there has been a user switch.
     *
     * @return Authenticatable|null The impersonator or null if there has been no user switch
     */
    public static function impersonator(): ?Authenticatable
    {
        // Check if there has been a user switch
        if (! self::isSwitch()) {
            return null;
        }

        // Retrieve the original authenticated user from the provider using the stored ID
        $id = session()->get(self::SESSION_NAME);

        return self::getAuth()->getProvider()->retrieveById($id);
    }
}
