<?php

declare(strict_types=1);

namespace Orchid\Tests;

use Orchestra\Testbench\TestCase;
use Orchid\Platform\Models\User;

/**
 * Class TestUnitCase.
 */
abstract class TestFeatureCase extends TestCase
{
    use Environment;

    private ?User $user = null;

    protected function createAdminUser(): User
    {
        $this->user ??= User::factory()->create();

        return $this->user;
    }
}
