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

    public static function json(string $selector): string
    {
        return Str::of($selector)
            ->replaceMatches('/->(0|[1-9][0-9]*)(?=->|\z)/', '[$1]')
            ->replaceMatches('/\A([A-Za-z0-9_-]+)\[/', '$1->[')
            ->toString();
    }
}
