<?php

namespace Orchid\Tests\Unit\Screen\Layouts;

use Orchid\Screen\Fields\Input;
use Orchid\Screen\Layouts\Rows;
use Orchid\Screen\Layouts\Split;
use Orchid\Screen\Repository;
use Orchid\Tests\TestUnitCase;

class SplitTest extends TestUnitCase
{
    public function testBase(): void
    {
        $layout = $this->getSplitClass([
            Rows::make([Input::make('first')]),
            Rows::make([Input::make('last')]),
        ]);

        $html = $layout->build(new Repository);

        $this->assertStringContainsString('class="layout-split"', $html);
        $this->assertStringContainsString('--split-first: 6; --split-second: 6;', $html);
    }

    public function testRatio(): void
    {
        $layout = $this->getSplitClass([
            Rows::make([Input::make('first')]),
            Rows::make([Input::make('last')]),
        ])->ratio('20/80');

        $html = $layout->build(new Repository);

        $this->assertStringContainsString('class="layout-split"', $html);
        $this->assertStringContainsString('--split-first: 2; --split-second: 10;', $html);
    }

    public function testRatioInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $layout = $this->getSplitClass([
            Rows::make([Input::make('first')]),
            Rows::make([Input::make('last')]),
        ])->ratio('5/96');

        $layout->build(new Repository);
    }

    public function testReverseOnPhone(): void
    {
        $layout = $this->getSplitClass([
            Rows::make([Input::make('first')]),
            Rows::make([Input::make('last')]),
        ])->ratio('20/80')->reverseOnPhone();

        $html = $layout->build(new Repository);

        $this->assertStringContainsString('class="layout-split layout-split-reverse"', $html);
        $this->assertStringContainsString('--split-first: 2; --split-second: 10;', $html);
    }

    /**
     * @param $layouts
     */
    private function getSplitClass($layouts): Split
    {
        return new class($layouts) extends Split {};
    }
}
