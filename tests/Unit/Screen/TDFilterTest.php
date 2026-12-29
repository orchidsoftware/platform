<?php

namespace Orchid\Tests\Unit\Screen;

use ArrayObject;
use Iterator;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\TD;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;

class TDFilterTest extends TestUnitCase
{
    #[TestWith([null, null, 'metadata->weight'])]
    #[TestWith(['metadata.weight', null, 'metadata->weight'])]
    #[TestWith(['metadata->weight', 'asc', '-metadata->weight'])]
    #[TestWith(['-metadata->weight', 'desc', 'metadata->weight'])]
    public function testTheHeaderTogglesTheRequestedSort(?string $sort, ?string $direction, string $next): void
    {
        request()->replace(['sort' => $sort]);

        $this->assertSame($direction, get_sort('metadata->weight'));
        $this->assertSame($direction !== null, is_sort('metadata->weight'));
        $this->assertStringEndsWith('?sort='.urlencode($next), TD::make('metadata->weight')->sort()->buildSortUrl());
    }

    public function testFilterIsRenderedBeforeTheColumnTitle(): void
    {
        $view = (string) TD::make('name', 'Column title')
            ->filter()
            ->buildTh();

        $titlePosition = strpos($view, 'Column title');
        $filterPosition = strpos($view, 'data-controller="filter"');

        $this->assertIsInt($titlePosition);
        $this->assertIsInt($filterPosition);
        $this->assertLessThan($titlePosition, $filterPosition);
        $this->assertStringContainsString(
            'd-inline-flex align-items-center align-middle flex-nowrap gap-1 text-nowrap',
            $view,
        );
    }

    public function testTdSimpleFilter(): void
    {
        request()->replace([
            'filter' => ['name' => 'username'],
        ]);

        $view = TD::make('name')
            ->filter()
            ->buildTh();

        $this->assertStringContainsString('username', $view);
    }

    public function testTheDateRangePickerSubmitsCalendarDatesWithoutTime(): void
    {
        $html = TD::make('created_at')->filter(TD::FILTER_DATE_RANGE)->buildTh()->render();

        $this->assertStringContainsString('data-datetime-date-format="Y-m-d"', $html);
    }

    #[TestWith([TD::FILTER_DATE_RANGE, '2026-01-15'])]
    #[TestWith([TD::FILTER_NUMBER_RANGE, '0'])]
    public function testAnExactValueFillsBothRangeInputs(string $type, string $value): void
    {
        request()->replace(['filter' => ['total' => $value]]);

        $html = TD::make('total')->filter($type)->buildTh()->render();
        $xpath = $this->xpath($html);

        foreach (['from', 'to'] as $bound) {
            $input = $this->firstElement($xpath, '//input[@name="filter[total]['.$bound.']"]');
            $this->assertSame($value, $input->getAttribute('value'));
        }

        $this->assertStringContainsString("<span>$value</span>", $html);
    }

    #[TestWith([TD::FILTER_DATE_RANGE, '2026-01-01', '2026-01-31'])]
    #[TestWith([TD::FILTER_NUMBER_RANGE, '0', '50'])]
    public function testRangeFiltersDisplayTheSubmittedBounds(string $type, string $from, string $to): void
    {
        request()->replace(['filter' => ['total' => ['to' => $to, 'from' => $from]]]);

        $html = TD::make('total')->filter($type)->buildTh()->render();

        $this->assertStringContainsString('name="filter[total][from]"', $html);
        $this->assertStringContainsString('name="filter[total][to]"', $html);
        $this->assertStringContainsString("<span>$from - $to</span>", $html);
        $this->assertSame("$from - $to", get_filter_string('total'));
    }

    public function testSelectFilterDisplaysLabelsFromIterableOptions(): void
    {
        request()->replace(['filter' => ['status' => ['paid']]]);

        $options = static function () {
            yield 'paid' => 'Paid invoices';
        };

        $view = TD::make('status')
            ->filter(TD::FILTER_SELECT, $options())
            ->buildTh();

        $this->assertStringContainsString('<span>Paid invoices</span>', $view->render());
    }

    public function testSelectFilterReadsTheOptionsWhenRendering(): void
    {
        request()->replace(['filter' => ['status' => ['paid']]]);

        $options = new class(['draft' => 'Draft invoices']) extends ArrayObject
        {
            public int $reads = 0;

            public function getIterator(): Iterator
            {
                $this->reads++;

                return parent::getIterator();
            }
        };
        $column = TD::make('status')->filter(TD::FILTER_SELECT, $options);

        $options['paid'] = 'Paid invoices';
        $first = $column->buildTh()->render();
        $this->assertSame(1, $options->reads);
        $this->assertStringContainsString('>Paid invoices</option>', $first);
        $this->assertStringContainsString('<span>Paid invoices</span>', $first);

        $options['paid'] = 'Settled invoices';
        $second = $column->buildTh()->render();
        $this->assertSame(2, $options->reads);
        $this->assertStringContainsString('>Settled invoices</option>', $second);
        $this->assertStringContainsString('<span>Settled invoices</span>', $second);
    }

    public function testTdSimpleFilterCallableValueArgument(): void
    {
        request()->replace([
            'filter' => ['number' => 2022],
        ]);

        $view = TD::make('number')
            ->filter(Input::make(), fn (int $value): string => (string) ($value * 2))
            ->buildTh();

        $this->assertStringContainsString('4044', $view);
    }

    public function testTdSimpleFilterCallableValueMethod(): void
    {
        request()->replace([
            'filter' => ['number' => 2022],
        ]);

        $view = TD::make('number')
            ->filter()
            ->filterValue(fn (int $value): string => (string) ($value * 2))
            ->buildTh();

        $this->assertStringContainsString('4044', $view);
    }

    public function testEmptyFilterRendersWithoutCallingTheFormatter(): void
    {
        request()->replace([
            'filter' => null,
        ]);

        $view = TD::make('number', 'Order number')
            ->filter()
            ->filterValue(fn (): never => $this->fail('The formatter was called for an empty filter.'))
            ->buildTh();

        $this->assertStringContainsString('Order number', $view);
    }
}
