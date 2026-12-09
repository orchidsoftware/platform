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
     * List sortable columns, relationship paths, and JSON selectors, or map keys to custom sorts.
     *
     * @param array<int|string, string> $columns
     */
    public function __construct(public array $columns) {}
}
