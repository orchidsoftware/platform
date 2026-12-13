<?php

declare(strict_types=1);

namespace Orchid\Filters\Attributes;

use Attribute;

/**
 * Declare the columns accepted by URL sorting.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SortableBy
{
    /**
     * List sortable columns, relationship paths and JSON selectors.
     * Map a key to a class with an __invoke() method to customize its order.
     * The handler receives the Eloquent builder, the key and the direction (asc or desc).
     *
     * @param array<int|string, string> $columns
     */
    public function __construct(public array $columns) {}
}
