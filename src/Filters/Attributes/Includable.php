<?php

declare(strict_types=1);

namespace Orchid\Filters\Attributes;

use Attribute;

/**
 * Relationships that may be requested through the include parameter.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Includable
{
    /** @param list<string> $relations */
    public function __construct(public array $relations) {}
}
