<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class WhereBetween extends ColumnFilter
{
    protected function apply(Builder $query, string $column): void
    {
        $values = $this->getHttpValue();

        abort_unless(
            is_array($values)
                && count($values) === 2
                && collect($values)->every(fn ($value) => is_scalar($value)),
            400,
            'Expected two bounds.'
        );

        $query->whereBetween($column, $values);
    }
}
