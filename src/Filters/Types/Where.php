<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class Where extends BaseHttpEloquentFilter
{
    /**
     * Apply an equality condition using the submitted filter value.
     */
    public function run(Builder $builder): Builder
    {
        return $this->applyToColumn(
            $builder,
            fn (Builder $query, string $column) => $query->where($column, $this->getHttpValue()),
        );
    }
}
