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
        return $this->applyRange($builder, 'min', 'max', 'where');
    }
}
