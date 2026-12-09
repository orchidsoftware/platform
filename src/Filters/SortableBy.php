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
     * List columns and Laravel JSON selectors, or map fields to custom sort classes.
     *
     * @param array<int|string, string> $columns
     */
    public function __construct(public array $columns) {}
}
