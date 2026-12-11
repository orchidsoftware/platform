<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Support\Str;

/**
 * @internal
 */
final readonly class ColumnPath
{
    private function __construct(
        public string $relation,
        public string $column,
    ) {}

    /**
     * Only dots before the first JSON selector separate relationships.
     */
    public static function parseRelation(string $selector): ?self
    {
        $column = Str::before($selector, '->');

        if (! str_contains($column, '.')) {
            return null;
        }

        $relation = Str::beforeLast($column, '.');

        return new self($relation, self::normalizeJsonPath(Str::after($selector, $relation.'.')));
    }

    /**
     * Convert numeric path segments to Laravel array indexes, e.g. scores->items->0 to scores->items[0].
     */
    public static function normalizeJsonPath(string $selector): string
    {
        if (! str_contains($selector, '->')) {
            return $selector;
        }

        $segments = Str::of($selector)->explode('->');
        $json = $segments->shift().'->';

        foreach ($segments as $index => $key) {
            if (ctype_digit($key) && ($key === '0' || ! str_starts_with($key, '0'))) {
                $json .= '['.$key.']';

                continue;
            }

            $json .= $index === 0 ? $key : '->'.$key;
        }

        return $json;
    }
}
