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
        $this->browse(function (Browser $browser): void {
            $user = $this->createAdminUser();
            $email = $this->faker()->safeEmail();
            $browser
                ->loginAs($user)
                ->visitRoute('orchid.users')
                ->clickLink($user->name, 'table a')
                ->waitForRoute('orchid.users.edit', ['user' => $user])
                ->waitFor('input[name="user[email]"]')
                ->assertInputValue('user[email]', $user->email)
                ->type('user[email]', $email)
                ->press('Save')
                ->waitForRoute('orchid.users')
                ->waitForText('User was saved.')
                ->clickLink($user->name, 'table a')
                ->waitForRoute('orchid.users.edit', ['user' => $user])
                ->waitFor('input[name="user[email]"]')
                ->assertInputValue('user[email]', $email);
        });
    }

    public function testListPage(): void
    {
        $this->browse(function (Browser $browser): void {
            $user = $this->createAdminUser();
            $browser
                ->loginAs($user, 'web')
                ->assertAuthenticatedAs($user)
                ->visitRoute('orchid.users')
                ->assertSee('User Management')
                ->assertSee('A comprehensive list of all registered users, including their profiles and privileges');
        });
    }

    public function testListAsync(): void
    {
        $this->browse(function (Browser $browser): void {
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
