<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Attribute;

/**
 * Declare the columns accepted by URL sorting.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SortableBy
{
    /**
     * Use '*' for visible table columns and map column names to Sort classes for custom ordering.
     *
     * @param string|array<int|string, string> $columns
     * @param list<string>                     $except
     */
    public function __construct(
        public string|array $columns,
        public array $except = [],
    ) {}
}
