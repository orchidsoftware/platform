<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Support;

use Orchid\Support\Color;
use PHPUnit\Framework\TestCase;

class ColorTest extends TestCase
{
    /**
     * Test that the `name` method returns the correct string for each color case.
     */
    public function testNameMethod(): void
    {
        $this->assertSame('info', Color::INFO->name());
        $this->assertSame('success', Color::SUCCESS->name());
        $this->assertSame('warning', Color::WARNING->name());
        $this->assertSame('default', Color::BASIC->name());
        $this->assertSame('default', Color::DEFAULT->name());
        $this->assertSame('danger', Color::DANGER->name());
        $this->assertSame('danger', Color::ERROR->name());
        $this->assertSame('primary', Color::PRIMARY->name());
        $this->assertSame('secondary', Color::SECONDARY->name());
        $this->assertSame('light', Color::LIGHT->name());
        $this->assertSame('dark', Color::DARK->name());
        $this->assertSame('link', Color::LINK->name());
    }

    /**
     * Test that the dynamically generated methods return the correct color case for each name.
     * It is used to maintain backwards compatibility to 13.0.
     */
    public function testDynamicColorMethods(): void
    {
        $this->assertEquals(Color::INFO, Color::INFO());
        $this->assertEquals(Color::SUCCESS, Color::SUCCESS());
        $this->assertEquals(Color::WARNING, Color::WARNING());
        $this->assertEquals(Color::BASIC, Color::BASIC());
        $this->assertEquals(Color::DEFAULT, Color::DEFAULT());
        $this->assertEquals(Color::DANGER, Color::DANGER());
        $this->assertEquals(Color::PRIMARY, Color::PRIMARY());
        $this->assertEquals(Color::SECONDARY, Color::SECONDARY());
        $this->assertEquals(Color::LIGHT, Color::LIGHT());
        $this->assertEquals(Color::DARK, Color::DARK());
        $this->assertEquals(Color::LINK, Color::LINK());
    }
}
