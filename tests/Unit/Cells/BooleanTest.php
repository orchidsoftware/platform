<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Cells;

use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Tests\TestUnitCase;

class BooleanTest extends TestUnitCase
{
    public function testRenderBooleanComponent(): void
    {
        $component = new Boolean(true);

        $html = $component->render();
        $this->assertStringContainsString('text-success', $html);
        $this->assertSame('●', strip_tags($html));

        $component = new Boolean(false);

        $html = $component->render();
        $this->assertStringContainsString('text-danger', $html);
        $this->assertSame('●', strip_tags($html));
    }

    public function testRenderBooleanWithNullComponent(): void
    {
        $component = new Boolean(null);

        $html = $component->render();
        $this->assertStringContainsString('text-danger', $html);
        $this->assertSame('●', strip_tags($html));
    }

    public function testRenderBooleanWithLabelComponent(): void
    {
        $component = new Boolean(true, true: 'Enabled', false: 'Disabled');

        $html = $component->render();
        $this->assertStringContainsString('text-success', $html);
        $this->assertSame('●Enabled', strip_tags($html));

        $component = new Boolean(false, true: 'Enabled', false: 'Disabled');

        $html = $component->render();
        $this->assertStringContainsString('text-danger', $html);
        $this->assertSame('●Disabled', strip_tags($html));
    }
}
