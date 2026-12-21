<?php

declare(strict_types=1);

namespace Orchid\Filters\Types;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class WhereDateBetween extends ColumnFilter
{
    public function shouldApply(): bool
    {
        return parent::shouldApply() && $this->bounds('start', 'end') !== [];
    }

    protected function apply(Builder $query, string $column): void
    {
        foreach ($this->bounds('start', 'end') as $operator => $bound) {
            $query->whereDate($column, $operator, self::dateValue($bound));
        }
    }
}
