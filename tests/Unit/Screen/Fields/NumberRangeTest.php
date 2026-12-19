<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Orchid\Screen\Fields\NumberRange;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

/**
 * Class NumberRangeTest.
 */
class NumberRangeTest extends TestFieldsUnitCase
{
    public function testInstance(): void
    {
        $field = NumberRange::make('num');

        $view = self::renderField($field);

        $this->assertStringContainsString('name="num[from]"', $view);
        $this->assertStringContainsString('name="num[to]"', $view);
    }

    public function testValueInstance(): void
    {
        $from = 3.14;
        $to = 42;

        $field = NumberRange::make('num')
            ->value([
                'from' => $from,
                'to'   => $to,
            ]);

        $view = self::renderField($field);

        $this->assertStringContainsString(sprintf('value="%s"', $from), $view);
        $this->assertStringContainsString(sprintf('value="%s"', $to), $view);
    }
}
