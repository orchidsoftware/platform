<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Cells;

use Carbon\Carbon;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Tests\TestUnitCase;

class DateTimeSplitTest extends TestUnitCase
{
    public function testRenderDateTimeSplitTestComponent(): void
    {
        $time = '2022-01-01 12:34:56';

        $component = new DateTimeSplit($time);

        $html = $component->render();
        $this->assertStringStartsWith('<time', $html);
        $this->assertStringContainsString('>Jan 1, 2022<span', $html);
        $this->assertStringEndsWith('>Sat, 12:34</span></time>', $html);
    }

    public function testRenderDateTimeSplitWithFormatComponent(): void
    {
        $time = '2022-01-01 12:34:56';

        $component = new DateTimeSplit($time, upperFormat: 'Y-m-d', lowerFormat: 'H:i:s.uP');

        $html = $component->render();
        $this->assertStringStartsWith('<time', $html);
        $this->assertStringContainsString('>2022-01-01<span', $html);
        $this->assertStringEndsWith('>12:34:56.000000+00:00</span></time>', $html);
    }

    public function testRenderDateTimeSplitWithTimeZoneComponent(): void
    {
        $time = Carbon::parse('2022-01-01 12:34:56', 'Europe/Moscow');

        $component = new DateTimeSplit($time, lowerFormat: 'H:i:s.uP');

        $html = $component->render();
        $this->assertStringStartsWith('<time', $html);
        $this->assertStringContainsString('>Jan 1, 2022<span', $html);
        $this->assertStringEndsWith('>12:34:56.000000+03:00</span></time>', $html);
    }
}
