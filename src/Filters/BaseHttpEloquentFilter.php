<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
        return $this->request->collect('filter')
            ->get($this->column, fn () => $this->request->input('filter.'.$this->column));
    }

    public function isApply(): bool
    {
        return ($this->request->collect('filter')->has($this->column)
            && in_array('filter.'.$this->column, $this->parameters() ?? [], true))
            || parent::isApply();
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>     $builder
     * @param 'where'|'whereDate' $method
     *
     * @return Builder<TModel>
     */
    protected function applyRange(Builder $builder, string $from, string $to, string $method): Builder
    {
        $value = $this->getHttpValue();
        $bounds = array_filter([
            '>=' => $value[$from] ?? null,
            '<=' => $value[$to] ?? null,
        ], filled(...));

        // An empty whereHas would exclude models without a related row.
        if ($bounds === []) {
            return $builder;
        }

        return $this->applyToColumn(
            $builder,
            static function (Builder $query, string $column) use ($bounds, $method): void {
                foreach ($bounds as $operator => $bound) {
                    $query->{$method}($column, $operator, $bound);
                }
            },
        );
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
