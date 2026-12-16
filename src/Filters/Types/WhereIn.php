<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Orchid\Filters\ColumnFilter;

class WhereIn extends ColumnFilter
{
    protected function apply(Builder $query, string $column): void
    {
        $value = $this->getHttpValue();
        $values = Collection::wrap(is_string($value) ? explode(',', $value) : $value);

        abort_if($values->contains(fn ($item) => is_array($item)), 400, 'Expected a flat list.');

        $query->whereIn($column, $values);
    }
}
