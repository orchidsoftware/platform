<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class Like extends ColumnFilter
{
    protected function apply(Builder $query, string $column): void
    {
        $value = $this->getHttpValue();
        abort_unless(is_scalar($value) || $value instanceof \Stringable, 400, 'Expected a search term.');

        $query->whereLike($column, '%'.$value.'%');
    }
}
