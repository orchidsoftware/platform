<?php

declare(strict_types=1);

namespace Orchid\Filters\Attributes;

use Attribute;
use Orchid\Filters\QueryFilter;

/**
 * Declare the columns and filter types accepted from the URL.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FilterableBy
{
    /**
     * @param array<string, class-string<QueryFilter>> $columns
     */
    public function __construct(public array $columns) {}
}
