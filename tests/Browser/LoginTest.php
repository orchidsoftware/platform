<?php

declare(strict_types=1);

namespace Orchid\Tests\Browser;

use Laravel\Dusk\Browser;
use Orchid\Tests\TestBrowserCase;

class LoginTest extends TestBrowserCase
{
    public function testLogout(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->createAdminUser();

            // login
            $browser
                ->visitRoute('orchid.login')
                ->waitForText('Sign in to your account')
                ->assertSee('Stay signed in on this device')
                ->assertAttribute('[data-password-target="toggle"]', 'aria-label', 'Show password')
                ->click('[data-password-target="toggle"]')
                ->assertAttribute('input[name="password"]', 'type', 'text')
                ->assertAttribute('[data-password-target="toggle"]', 'aria-label', 'Hide password')
                ->click('[data-password-target="toggle"]')
                ->assertAttribute('input[name="password"]', 'type', 'password')

                // invalid login
                ->type('email', 'admin@admin.com')
                ->type('password', 'error')
                ->press('Login')
                ->waitForText('The details you entered did not match our records. Please double-check and try again.')
                ->assertSee('The details you entered did not match our records. Please double-check and try again.')

                // valid login
                ->type('email', $user->email)
                ->type('password', 'password')
                ->press('Login')
                ->waitForLocation('/dashboard/main')
                ->waitForText('Get Started');

            // Redirect to home
            $browser
                ->visitRoute('orchid.login')
                ->waitForRoute(config('orchid.index'));

            // Logout
            $browser
                ->visitRoute('orchid.profile')
                ->waitForText('Sign out')
                ->press('Sign out')
                ->waitForRoute('orchid.login');

            // Redirect to login
            $browser
                ->visitRoute('orchid.main')
                ->waitForLocation('/dashboard/login')
                ->assertSee('Welcome back')
                ->assertSee('Use another account');
        });
    }

    public function testLogoutSkipsValidationWhenTheEmailFieldKeepsFocus(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->createAdminUser())
                ->visitRoute('orchid.profile')
                ->waitUntil(<<<'JS'
                    Boolean(window.application?.getControllerForElementAndIdentifier(
                        document.getElementById('post-form'), 'form'
                    ))
                    JS)
                ->type('user[email]', 'invalid-email')
                ->assertScript('document.activeElement.name', 'user[email]')
                ->assertScript('document.activeElement.validity.valid', false);

            $browser->script(<<<'JS'
                const logout = document.querySelector('button[formaction$="/logout"]');
                logout.form.requestSubmit(logout);
                JS);

            $browser->waitForRoute('orchid.login')->assertGuest();
        });
    }
}
