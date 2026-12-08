<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Layouts;

use DOMDocument;
use DOMXPath;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Layouts\Rows;
use Orchid\Screen\Layouts\Tabs;
use Orchid\Screen\Repository;
use Orchid\Tests\TestUnitCase;

class TabsTest extends TestUnitCase
{
    public function testSelectsFirstAvailableTabWhenRequestedTabIsHidden(): void
    {
        $tabs = Tabs::make([
            'Public'     => Rows::make([Input::make('public_field')]),
            'Restricted' => Rows::make([Input::make('restricted_field')])->canSee(false),
        ])->activeTab('Restricted');

        $this->assertSelectedTab($tabs, 'Public');
    }

    public function testSelectsTabWithNumericName(): void
    {
        $tabs = Tabs::make([
            'Other' => Rows::make([Input::make('other')]),
            '42'    => Rows::make([Input::make('answer')]),
        ])->activeTab('42');

        $this->assertSelectedTab($tabs, '42');
    }

    private function assertSelectedTab(Tabs $tabs, string $name): void
    {
        $document = new DOMDocument;
        $document->loadHTML(
            $tabs->build(new Repository)->render(),
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $xpath = new DOMXPath($document);
        $selected = $xpath->query('//*[@role="tab" and @aria-selected="true"]');
        $this->assertSame(1, $selected->length);

        $tab = $selected->item(0);
        $this->assertSame($name, trim($tab->textContent));
        $this->assertSame('0', $tab->getAttribute('tabindex'));
        $this->assertSame(1, $xpath->query('//*[@role="tab" and @tabindex="0"]')->length);

        $panel = $this->firstElement($xpath, '//*[@role="tabpanel" and @id="'.$tab->getAttribute('aria-controls').'"]');
        $this->assertSame($tab->getAttribute('id'), $panel->getAttribute('aria-labelledby'));
    }
}
