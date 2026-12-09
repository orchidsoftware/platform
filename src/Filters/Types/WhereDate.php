<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereDate extends BaseHttpEloquentFilter
{
    /**
     * Filter the column by the submitted date.
     */
    public function run(Builder $builder): Builder
    {
        return $this->applyToColumn(
            $builder,
            fn (Builder $query, string $column) => $query->whereDate($column, $this->getHttpValue()),
        );
    }
}
