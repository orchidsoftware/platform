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

        $this->assertStringContainsString('name="num[min]"', $view);
        $this->assertStringContainsString('name="num[max]"', $view);
        $this->assertStringContainsString('id="min_num"', $view);
        $this->assertStringContainsString('id="max_num"', $view);
    }

    public function testValueInstance(): void
    {
        $min = 3.14;
        $max = 42;

        $field = NumberRange::make('num')
            ->value([
                'min' => $min,
                'max' => $max,
            ]);

        $view = self::renderField($field);

        $this->assertStringContainsString(sprintf('value="%s"', $min), $view);
        $this->assertStringContainsString(sprintf('value="%s"', $max), $view);
    }

    public function testCustomFieldIdConnectsBothLabelsToTheirInputs(): void
    {
        $field = NumberRange::make('price')->id('price-filter');

        $view = self::renderField($field);

        $this->assertStringContainsString('for="min_price-filter"', $view);
        $this->assertStringContainsString('id="min_price-filter"', $view);
        $this->assertStringContainsString('for="max_price-filter"', $view);
        $this->assertStringContainsString('id="max_price-filter"', $view);
    }
}
