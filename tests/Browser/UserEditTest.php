<?php

declare(strict_types=1);

namespace Orchid\Tests\Browser;

use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Orchid\Tests\TestBrowserCase;

class UserEditTest extends TestBrowserCase
{
    public function testEditPage(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->createAdminUser();
            $email = $this->faker()->safeEmail();
            $browser
                ->loginAs($user)
                ->visitRoute('orchid.users')
                ->clickLink($user->name, 'table a')
                ->waitForRoute('orchid.users.edit', $user)
                ->waitFor('input[name="user[email]"]')
                ->assertInputValue('user[email]', $user->email)
                ->type('user[email]', $email)
                ->press('Save')
                ->waitForRoute('orchid.users')
                ->waitForText('User was saved.')
                ->clickLink($user->name, 'table a')
                ->waitForRoute('orchid.users.edit', $user)
                ->waitFor('input[name="user[email]"]')
                ->assertInputValue('user[email]', $email);
        });
    }

    public function testListPage(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->createAdminUser();
            $browser
                ->loginAs($user, 'web')
                ->assertAuthenticatedAs($user)
                ->visitRoute('orchid.users')
                ->assertSee('User Management')
                ->assertSee('A comprehensive list of all registered users, including their profiles and privileges');
        });
    }

    public function testColumnFilterTracksTableScrollWithoutNativeAnchoring(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->createAdminUser())
                ->visitRoute('orchid.users');

            $browser->script('document.querySelector(".table-responsive").style.maxInlineSize = "240px";');
            $trigger = 'thead th button[aria-haspopup="true"]';

            $browser->click($trigger)->waitFor('.dropdown-menu:popover-open');

            $positions = $browser->driver->executeAsyncScript(<<<'JS'
                const [selector, done] = arguments;
                const trigger = document.querySelector(selector);
                const menu = document.querySelector('.dropdown-menu:popover-open');
                menu.style.positionAnchor = 'none';
                const scroller = trigger.closest('.table-responsive');
                const read = () => [trigger.getBoundingClientRect().x, menu.getBoundingClientRect().x];

                const before = read();
                scroller.scrollLeft += 16;
                requestAnimationFrame(() => requestAnimationFrame(() => done([before, read()])));
                JS, [$trigger]);

            [[$triggerBefore, $menuBefore], [$triggerAfter, $menuAfter]] = $positions;
            $this->assertGreaterThan(0, $triggerBefore - $triggerAfter);
            $this->assertEqualsWithDelta($triggerBefore - $triggerAfter, $menuBefore - $menuAfter, 1);
        });
    }

    public function testListAsync(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->createAdminUser();
            $string = Str::random(5);

            $browser
                ->loginAs($user)
                ->visitRoute('orchid.users')
                ->pressAndWaitFor($user->email)
                ->waitFor('input[name="user[name]"]')
                ->type('user[name]', $string)
                ->press('Apply')
                ->waitForText('User was saved.', 10)
                ->waitForText($string)
                ->assertSee($string);
        });
    }
}
