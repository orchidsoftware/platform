<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface Sort
{
    /**
     * Apply ordering for the requested property.
     *
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    public function __invoke(Builder $query, string $property, string $direction): void;
}
