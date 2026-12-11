<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class WhereMinMax extends ColumnFilter
{
    /**
     * Apply the submitted minimum and maximum bounds when present.
     */
    public function run(Builder $builder): Builder
    {
        return $this->applyRange($builder, 'min', 'max', 'where');
    }
}
