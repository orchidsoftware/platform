<?php

namespace Orchid\Tests\Unit\Screen;

use Illuminate\Database\Eloquent\Model;
use Orchid\Platform\Models\User;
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

    public function testLiteralRepositoryKeyTakesPrecedenceOverJson(): void
    {
        $cell = TD::make('metadata->locale');
        $row = new Repository(['metadata' => ['locale' => 'nested'], 'metadata->locale' => 'literal']);

        $this->assertSame('literal', $cell->buildTd($row)->getData()['value']);

        $row->set(['metadata->locale' => null]);

        $this->assertNull($cell->buildTd($row)->getData()['value']);
    }

    public function testJsonCellReadsNestedValuesAndProjectedAttributesOnStrictModels(): void
    {
        $strict = Model::preventsAccessingMissingAttributes();
        Model::preventAccessingMissingAttributes();

        try {
            $row = (new User)->newFromBuilder(['metadata' => '{"locale":"nested"}']);
            $row->mergeCasts(['metadata' => 'array']);
            $cell = TD::make('metadata->locale');

            $this->assertSame('nested', $cell->buildTd($row)->getData()['value']);

            $row->setRawAttributes(['metadata' => '{"locale":"nested"}', 'metadata->locale' => null]);

            $this->assertNull($cell->buildTd($row)->getData()['value']);
        } finally {
            Model::preventAccessingMissingAttributes($strict);
        }
    }

    public function testCustomSourceCanResolveAFullJsonSelector(): void
    {
        $row = new class extends Repository
        {
            public function getContent(string $key, $default = null): mixed
            {
                return parent::getContent('fields.'.$key, $default);
            }
        };

        $row->set('fields', [
            'metadata->locale' => 'literal',
            'metadata'         => ['locale' => 'nested', 'language' => 'French'],
        ]);

        $this->assertSame('literal', TD::make('metadata->locale')->buildTd($row)->getData()['value']);
        $this->assertSame('French', TD::make('metadata->language')->buildTd($row)->getData()['value']);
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
