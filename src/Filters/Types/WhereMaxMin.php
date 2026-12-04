<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereMaxMin extends BaseHttpEloquentFilter
{
    /**
     * Apply the submitted minimum and maximum bounds when present.
     */
    public function run(Builder $builder): Builder
    {
        $value = $this->getHttpValue();
        $minimum = $value['min'] ?? null;
        $maximum = $value['max'] ?? null;

        // Zero is a valid bound in a numeric range.
        $builder->when(
            $minimum || is_numeric($minimum),
            fn (Builder $query) => $query->where($this->column, '>=', $minimum),
        );
        $builder->when(
            $maximum || is_numeric($maximum),
            fn (Builder $query) => $query->where($this->column, '<=', $maximum),
        );

        return $builder;
    }
}
