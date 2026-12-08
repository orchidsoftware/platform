<?php

declare(strict_types=1);

namespace Orchid\Tests\Browser;

use Laravel\Dusk\Browser;
use Orchid\Tests\TestBrowserCase;
use Throwable;

class SearchDialogTest extends TestBrowserCase
{
    /** @throws Throwable */
    public function testSearchDialogRestoresFocusToTheSidebar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser
                ->loginAs($this->createAdminUser())
                ->visitRoute('orchid.main')
                ->waitFor('.search-trigger')
                ->click('.search-trigger')
                ->waitUntil("document.querySelector('#search-modal:modal') !== null")
                ->assertFocused('#search-modal input')
                ->keys('#search-modal input', '{escape}')
                ->waitUntil("document.querySelector('#search-modal[open]') === null")
                ->assertFocused('.search-trigger')
                ->click('.search-trigger')
                ->waitUntil("document.querySelector('#search-modal:modal') !== null")
                ->click('#search-modal button[aria-label="Close"]')
                ->waitUntil("document.querySelector('#search-modal[open]') === null")
                ->assertFocused('.search-trigger');
        });
    }
}
