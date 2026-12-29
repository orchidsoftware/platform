<?php

declare(strict_types=1);

namespace Orchid\Platform\Events;

use Illuminate\Console\Command;

class InstallEvent
{
    public function __construct(public Command $command) {}
}
