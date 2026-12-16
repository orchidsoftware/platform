<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class Where extends ColumnFilter
{
    protected function apply(Builder $query, string $column): void
    {
        $value = $this->getHttpValue();
        abort_if(is_array($value), 400, 'Expected a single value.');

        $query->where($column, $value);
    }
}
