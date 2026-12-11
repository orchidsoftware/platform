<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class WhereBetween extends ColumnFilter
{
    /**
     * Constrain the column to the submitted value range.
     */
    public function run(Builder $builder): Builder
    {
        return $this->applyToColumn(
            $builder,
            fn (Builder $query, string $column) => $query->whereBetween($column, $this->getHttpValue()),
        );
    }
}
