<?php

namespace Orchid\Tests\App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Screen\Filter;

class WithoutDisplayFilter extends Filter
{
    public function run(Builder $builder): Builder
    {
        return $builder;
    }
}
