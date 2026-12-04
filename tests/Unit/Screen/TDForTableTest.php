<?php

namespace Orchid\Tests\Unit\Screen;

use Orchid\Screen\Repository;
use Orchid\Screen\TD;
use Orchid\Tests\TestUnitCase;

class TDForTableTest extends TestUnitCase
{
    public function testSortIndicatorSpaceIsReserved(): void
    {
        $view = (string) TD::make('name')->sort()->buildTh();

        $this->assertStringContainsString(
            'table-sort-indicator d-inline-flex align-items-center justify-content-center',
            $view,
        );
    }

    public function testSortLinkCyclesThroughAscendingDescendingAndCleared(): void
    {
        $column = TD::make('name')->sort();
        request()->query->replace(['tab' => 'all']);

        foreach (['name', '-name', null] as $sort) {
            $view = (string) $column->buildTh();
            $link = $this->firstElement($this->xpath($view), '//th//a');
            parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);

            $this->assertSame($sort, $query['sort'] ?? null);
            $this->assertSame('all', $query['tab']);

            request()->query->set('sort', $query['sort'] ?? null);
        }
    }

    public function testClearingAColumnSortKeepsTheOtherSortKeys(): void
    {
        request()->query->replace(['sort' => ['-name', 'id']]);

        $url = TD::make('name')->buildSortUrl();
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame(['id'], $query['sort']);
    }

    public function testShowPopover(): void
    {
        $popover = 'Vivamus sagittis lacus vel augue laoreet rutrum faucibus.';

        $view = TD::make('name')->popover($popover)->buildTh();

        $this->assertStringContainsString($popover, $view);
    }

    public function testTdWidth(): void
    {
        $width = '100px';

        $view = TD::make('name')->width($width)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$width.'', $view);
    }

    public function testTdStyle(): void
    {
        $style = 'border-color: red;';

        $view = TD::make('name')->style($style)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="'.$style.'', $view);
    }

    public function testTdClass(): void
    {
        $class = 'my-custom-class';

        $view = TD::make('name')->class($class)
            ->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString($class, $view);
    }

    public function testTdWidthWithCustomStyle(): void
    {
        $width = '100px';
        $style = 'border-color: red;';

        $view = TD::make('name')
            ->width($width)
            ->style($style)
            ->buildTd(new Repository([
                'name' => 'value',
            ]));

        $this->assertStringContainsString('style="min-width:'.$width.'; '.$style.'', $view);
    }

    public function testTdWithoutWidth(): void
    {
        $view = TD::make('name')->buildTd(new Repository(['name' => 'value']));

        $this->assertStringNotContainsString('style="min-width:"', $view);
    }

    public function testTdWidthNumeric(): void
    {
        $integer = 100;

        $view = TD::make('name')->width($integer)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$integer.'px', $view);

        $float = 100.51;

        $view = TD::make('name')->width($float)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$float.'px', $view);
    }

    public function testTdWidthString(): void
    {
        $stringWithInteger = '100';

        $view = TD::make('name')->width($stringWithInteger)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$stringWithInteger.'px', $view);

        $stringWithFloat = '100.50';

        $view = TD::make('name')->width($stringWithFloat)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$stringWithFloat.'px', $view);

        $stringWithNotOnlyNumeric = '100em';

        $view = TD::make('name')->width($stringWithNotOnlyNumeric)->buildTd(new Repository(['name' => 'value']));

        $this->assertStringContainsString('style="min-width:'.$stringWithNotOnlyNumeric, $view);
    }

    public function testTdAlight(): void
    {
        $view = TD::make('name')->alignLeft()->buildTd(new Repository(['name' => 'value']));
        $this->assertStringContainsString('class="text-'.TD::ALIGN_LEFT, $view);

        $view = TD::make('name')->alignRight()->buildTd(new Repository(['name' => 'value']));
        $this->assertStringContainsString('class="text-'.TD::ALIGN_RIGHT, $view);

        $view = TD::make('name')->alignCenter()->buildTd(new Repository(['name' => 'value']));
        $this->assertStringContainsString('class="text-'.TD::ALIGN_CENTER, $view);
    }
}
