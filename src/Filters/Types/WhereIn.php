<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereIn extends BaseHttpEloquentFilter
{
    /**
     * Constrain the column to an array or comma-separated list of values.
     */
    public function run(Builder $builder): Builder
    {
        $value = $this->getHttpValue();
        $values = collect(is_string($value) ? explode(',', $value) : $value);

        return $this->applyToColumn(
            $builder,
            fn (Builder $query, string $column) => $query->whereIn($column, $values),
        );
    }
}
