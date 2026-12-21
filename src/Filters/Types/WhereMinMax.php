<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class WhereMinMax extends ColumnFilter
{
    public function shouldApply(): bool
    {
        return parent::shouldApply() && $this->bounds('min', 'max') !== [];
    }

    protected function apply(Builder $query, string $column): void
    {
        foreach ($this->bounds('min', 'max') as $operator => $bound) {
            $query->where($column, $operator, $bound);
        }
    }
}
