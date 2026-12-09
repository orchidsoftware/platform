<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereDateStartEnd extends BaseHttpEloquentFilter
{
    public function run(Builder $builder): Builder
    {
        $value = $this->getHttpValue();

        $start = $value['start'] ?? null;
        $end = $value['end'] ?? null;

        if (! $start && ! $end) {
            return $builder;
        }

        return $this->applyToColumn($builder, fn (Builder $query, string $column) => $query
            ->when($start, fn (Builder $query) => $query->whereDate($column, '>=', $start))
            ->when($end, fn (Builder $query) => $query->whereDate($column, '<=', $end)));
    }
}
