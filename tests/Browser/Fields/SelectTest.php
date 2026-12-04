<?php

declare(strict_types=1);

namespace Orchid\Tests\Browser\Fields;

use Laravel\Dusk\Browser;
use Orchid\Tests\TestBrowserCase;
use Throwable;

class SelectTest extends TestBrowserCase
{
    public function testAnOptionalLazySelectionCanBeCleared(): void
    {
        $user = $this->createAdminUser();
        $select = '[data-controller="select"]:has(select[name="relationFromModel"])';
        $option = $select.' .ts-dropdown [data-value="'.$user->getKey().'"]';

        $this->browse(function (Browser $browser) use ($user, $select, $option) {
            $browser->loginAs($user)
                ->visitRoute('test.base-select-screen')
                ->waitFor($select.' .ts-control')
                ->click($select.' .ts-control')
                ->waitFor($option)
                ->click($option)
                ->assertSelected('relationFromModel', (string) $user->getKey())
                ->mouseover($select.' .ts-control')
                ->click($select.' .clear-button')
                ->assertSelected('relationFromModel', '')
                ->press('Submit')
                ->waitForText('relationFromModel')
                ->assertSourceHas('"relationFromModel": null');
        });
    }

    /**
     * @throws Throwable
     */
    public function testSubmittedData(): void
    {
        $assert = collect([
            'choiceFromModel'                    => '1',
            'choiceEmptyOptions'                 => null,
            'choiceOptions'                      => '1',
            'choiceAssociativeOptions'           => 'red',
            'choiceOptionsWithEmpty'             => null,
            'choiceOptionsWithEmptyName'         => null,
            'relationFromModel'                  => null,
            'relationFromModelMultipleWithValue' => ['1'],
        ])->toJson(JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $this->browse(function (Browser $browser) use ($assert) {
            $browser
                ->loginAs($this->createAdminUser())
                ->visitRoute('test.base-select-screen')
                ->press('Submit')
                ->waitForText('choiceFromModel')
                ->assertSourceHas($assert);
        });
    }
}
