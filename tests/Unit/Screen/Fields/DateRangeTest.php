<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Orchid\Screen\Fields\DateRange;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

class DateRangeTest extends TestFieldsUnitCase
{
    public function testInstance(): void
    {
        $field = DateRange::make('date');

        $view = self::renderField($field);

        $this->assertStringContainsString('name="date[from]"', $view);
        $this->assertStringContainsString('name="date[to]"', $view);
    }

    public function testValueInstance(): void
    {
        $from = now()->subMonth();
        $to = now();

        $field = DateRange::make('date')
            ->value([
                'from' => $from,
                'to'   => $to,
            ]);

        $view = self::renderField($field);

        $this->assertStringContainsString(sprintf('value="%s"', $from->toDateTimeString()), $view);
        $this->assertStringContainsString(sprintf('value="%s"', $to->toDateTimeString()), $view);
    }

    public function testDisableMobile(): void
    {
        $field = DateRange::make('date')
            ->disableMobile();

        $view = self::renderField($field);

        $this->assertStringContainsString('data-datetime-disable-mobile="true"', $view);
    }

    public function testDisableMobileCanBeReEnabled(): void
    {
        $field = DateRange::make('date')
            ->disableMobile(false);

        $view = self::renderField($field);

        $this->assertStringContainsString('data-datetime-disable-mobile="false"', $view);
    }

    public function testFormat(): void
    {
        $field = DateRange::make('date')
            ->format('d-m-Y');

        $view = self::renderField($field);

        $this->assertStringContainsString('data-datetime-date-format="d-m-Y"', $view);
    }

    public function testServerFormat(): void
    {
        $from = '2024-01-15 10:00:00';
        $to = '2024-02-20 14:30:00';

        $field = DateRange::make('date')
            ->value([
                'from' => $from,
                'to'   => $to,
            ])
            ->serverFormat('Y-m-d');

        $view = self::renderField($field);

        $this->assertStringContainsString('2024-01-15', $view);
        $this->assertStringContainsString('2024-02-20', $view);
    }

    public function testServerFormatUsesDefaultFormat(): void
    {
        $from = '2024-01-15 10:00:00';
        $to = '2024-02-20 14:30:00';

        $field = DateRange::make('date')
            ->format('d/m/Y')
            ->value([
                'from' => $from,
                'to'   => $to,
            ])
            ->serverFormat();

        $view = self::renderField($field);

        $this->assertStringContainsString('15/01/2024', $view);
        $this->assertStringContainsString('20/02/2024', $view);
    }

    public function testAnEmptyEndDateStaysEmptyAfterFormatting(): void
    {
        $field = DateRange::make('date')
            ->value(['from' => '2026-01-01', 'to' => ''])
            ->serverFormat('Y-m-d');

        $view = self::renderField($field);

        $this->assertStringContainsString('value="2026-01-01"', $view);
        $this->assertStringContainsString('value=""', $view);
    }

    public function testServerFormatWithNullValues(): void
    {
        $field = DateRange::make('date')
            ->value([
                'from' => null,
                'to'   => null,
            ])
            ->serverFormat('Y-m-d');

        $view = self::renderField($field);

        $this->assertStringContainsString('name="date[from]"', $view);
        $this->assertStringContainsString('name="date[to]"', $view);
    }
}
