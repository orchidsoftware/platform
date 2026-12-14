<?php

declare(strict_types=1);

namespace Orchid\Filters\Contracts;

use Orchid\Filters\Filter;

interface FilterGroup
{
    /**
     * @return iterable<Filter|class-string<Filter>>
     */
    public function filters(): iterable;
}
