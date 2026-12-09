<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

abstract class BaseHttpEloquentFilter extends Filter
{
    /**
     * Constructor that initializes the filter with the specified column.
     *
     * @param string $column The database column that the filter will apply to.
     */
    public function __construct(protected string $column)
    {
        parent::__construct();
    }

    /**
     * Returns an array containing the matched filter parameters.
     *
     * This is used to map the column to its corresponding filter in the request.
     *
     * @return list<string> The array containing the filter parameter name.
     */
    public function parameters(): ?array
    {
        return ['filter.'.$this->column];
    }

    /**
     * Retrieves the value of the filter from the HTTP request.
     *
     * @return mixed The value of the filter input from the request, or null if not present.
     */
    public function getHttpValue(): mixed
    {
        return Arr::get($this->request->array('filter'), $this->column);
    }

    public function isApply(): bool
    {
        return (in_array('filter.'.$this->column, $this->parameters() ?? [], true)
            && Arr::has($this->request->array('filter'), $this->column))
            || parent::isApply();
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>                                  $builder
     * @param Closure(Builder<covariant Model>, string): mixed $filter
     *
     * @return Builder<TModel>
     */
    protected function applyToColumn(Builder $builder, Closure $filter): Builder
    {
        $selector = ColumnSelector::relation($this->column);

        if ($selector !== null) {
            [$relation, $column] = $selector;

            if ($builder->getModel()->isRelation(Str::before($relation, '.'))) {
                $column = ColumnSelector::json($column);

                return $builder->whereHas(
                    $relation,
                    fn (Builder $related) => $filter($related, $related->qualifyColumn($column)),
                );
            }
        }

        $filter($builder, ColumnSelector::json($this->column));

        return $builder;
    }
}
