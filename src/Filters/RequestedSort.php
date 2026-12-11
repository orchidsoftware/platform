<?php

declare(strict_types=1);

namespace Orchid\Filters;

/**
 * A single sort key from the request, such as -profile.city.
 *
 * @internal
 */
final readonly class RequestedSort
{
    public string $property;

    /** @var 'asc'|'desc' */
    public string $direction;

    public function __construct(string $sort)
    {
        $this->property = ltrim($sort, '-');
        $this->direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
    }
}
