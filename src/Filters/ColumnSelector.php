<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Support\Str;

/**
 * @internal
 */
final class ColumnSelector
{
    /**
     * Only dots before the first JSON selector separate relationships.
     *
     * @return array{string, string}|null
     */
    public static function relation(string $selector): ?array
    {
        $column = Str::before($selector, '->');

        if (! str_contains($column, '.')) {
            return null;
        }

        $relation = Str::beforeLast($column, '.');

        return [$relation, Str::after($selector, $relation.'.')];
    }

    /**
     * Convert numeric path segments to Laravel array indexes, e.g. scores->items->0 to scores->items[0].
     */
    public static function json(string $selector): string
    {
        if (! str_contains($selector, '->')) {
            return $selector;
        }

        [$column, $path] = explode('->', $selector, 2);
        $json = $column.'->';

        foreach (explode('->', $path) as $index => $key) {
            if (ctype_digit($key) && ($key === '0' || ! str_starts_with($key, '0'))) {
                $json .= '['.$key.']';

                continue;
            }

            $json .= $index === 0 ? $key : '->'.$key;
        }

        return $json;
    }
}
