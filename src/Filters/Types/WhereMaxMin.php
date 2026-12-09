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

        $min = $value['min'] ?? null;
        $max = $value['max'] ?? null;

        if (blank($min) && blank($max)) {
            return $builder;
        }

        return $this->applyToColumn($builder, fn (Builder $query, string $column) => $query
            ->when(filled($min), fn (Builder $query) => $query->where($column, '>=', $min))
            ->when(filled($max), fn (Builder $query) => $query->where($column, '<=', $max)));
    }
}
