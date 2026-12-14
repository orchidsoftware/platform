<?php

declare(strict_types=1);

namespace Orchid\Filters\Contracts;

use Orchid\Filters\Filter;

interface FilterRenderer
{
    public function render(Filter $filter): string;
}
