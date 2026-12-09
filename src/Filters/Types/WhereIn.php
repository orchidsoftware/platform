<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereIn extends BaseHttpEloquentFilter
{
    /**
     * Constrain the column to an array or comma-separated list of values.
     */
    public function run(Builder $builder): Builder
    {
        $query = $this->getHttpValue();

        $value = is_array($query) ? $query : Str::of($query)->explode(',');

        return $this->applyToColumn(
            $builder,
            fn (Builder $query, string $column) => $query->whereIn($column, $value),
        );
    }
}
