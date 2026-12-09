<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\BaseHttpEloquentFilter;

class WhereDateStartEnd extends BaseHttpEloquentFilter
{
    public function run(Builder $builder): Builder
    {
        return $this->applyRange($builder, 'start', 'end', 'whereDate');
    }
}
