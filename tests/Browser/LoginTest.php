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

            $browser->visitRoute('orchid.profile')->waitForText('Sign out');

            // ChromeDriver can acknowledge a mouse click without dispatching it.
            $browser->script(<<<'JS'
document.querySelector('button[formaction$="/logout"]').click();
JS);
            $browser->waitForRoute('orchid.login');

            // Redirect to login
            $browser
                ->visitRoute('orchid.main')
                ->waitForLocation('/dashboard/login')
                ->assertSee('Welcome back')
                ->assertSee('Use another account');
        });
    }
}
