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
        $path = Str::of($selector);
        $column = $path->before('->');

        if (! $column->contains('.')) {
            return null;
        }

        $relation = $column->beforeLast('.')->toString();

        return [$relation, $path->after($relation.'.')->toString()];
    }

    public static function json(string $selector): string
    {
        return Str::of($selector)
            ->replaceMatches('/->(0|[1-9][0-9]*)(?=->|\z)/', '[$1]')
            ->replaceMatches('/\A([A-Za-z0-9_-]+)\[/', '$1->[')
            ->toString();
    }
}
