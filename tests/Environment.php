<?php

declare(strict_types=1);

namespace Orchid\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Orchestra\Testbench\Concerns\WithWorkbench;

/**
 * @property-read Application $app Application initialized by Testbench for the test.
 */
trait Environment
{
    use LazilyRefreshDatabase;
    use WithWorkbench;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
