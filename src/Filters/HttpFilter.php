<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class HttpFilter
{
    /**
     * Characters accepted in URL column names before Laravel wraps the identifier.
     */
    private const string VALID_COLUMN_NAME_REGEX = '/\A[a-z_>-][a-z0-9_>-]*\z/i';

    protected Request $request;

    /** @var array<array-key, 'asc'|'desc'> */
    protected array $sorts = [];

    /** @var Collection<string, Collection<array-key, string>> */
    protected $options;

    public function __construct(?Request $request = null)
    {
        $this->request = ($request ?? request())->duplicate();

        if ($this->request->isJson()) {
            $this->request->setJson(clone $this->request->json());
        }

        // Reassigning a key preserves its first position and uses its last direction.
        foreach ($this->request->collect('sort') as $sort) {
            if (is_string($sort)) {
                $this->sorts[ltrim($sort, '-')] = str_starts_with($sort, '-') ? 'desc' : 'asc';
            }
        }
    }

    /**
     * Builds the query based on the filters and sorts extracted from the request.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder The builder to add the filters and sorts to.
     *
     * @throws BindingResolutionException
     *
     * @return Builder<TModel> The builder with the filters and sorts added.
     */
    public function build(Builder $builder): Builder
    {
        // @phpstan-ignore method.notFound (The model uses Filterable.)
        $this->options = $builder->getModel()->getOptionsFilter();

        $this
            ->addFiltersToQuery($builder)
            ->addSortsToQuery($builder);

        return $builder;
    }

    /**
     * Sanitizes a column name to ensure that it's valid.
     *
     * @param string $column The column name to sanitize.
     *
     * @throws HttpException
     *
     * @return string The sanitized column name.
     */
    public static function sanitize(string $column): string
    {
        // Laravel accepts numeric array indexes at the end of a JSON path segment.
        $name = str_contains($column, '->')
            ? preg_replace('/(?:\[\d+\])+(?=->|\z)/', '', $column)
            : $column;

        abort_unless(Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $name), Response::HTTP_BAD_REQUEST);

        return $column;
    }

    /**
     * Adds filters to the query.
     *
     * @param Builder<covariant Model> $builder The builder to add the filters to.
     *
     * @throws BindingResolutionException
     *
     * @return HttpFilter This HttpFilter instance.
     */
    protected function addFiltersToQuery(Builder $builder)
    {
        $filters = $this->options->get('allowedFilters')
            ->map(function ($filter, string $column) {
                $instance = app()->make($filter, ['column' => $column]);
                $instance->request = $this->request;

                return $instance;
            });

        // @phpstan-ignore method.notFound (The scope is supplied by Filterable.)
        $builder->filtersApply($filters);

        return $this;
    }

    /**
     * Applies the sorts to the Eloquent query builder.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder The Eloquent query builder to apply sorts to.
     *
     * @return HttpFilter This HttpFilter instance.
     */
    protected function addSortsToQuery(Builder $builder)
    {
        $allowedSorts = $this->options->get('allowedSorts');

        if ($this->sorts === [] || $allowedSorts->isEmpty()) {
            return $this;
        }

        [$customSorts, $columns] = $allowedSorts->partition(
            static fn (string $sort, int|string $key): bool => is_string($key),
        );

        $columns = $columns->mapWithKeys(
            static fn (string $property): array => [$property => ColumnSelector::json($property)],
        );

        foreach ($this->sorts as $property => $direction) {
            $property = (string) $property;
            $customSort = $customSorts->get($property);

            if ($customSort !== null) {
                $this->applyCustomSort($builder, $customSort, $property, $direction);

                continue;
            }

            $this->applyColumnSort($builder, $columns, $property, $direction);
        }

        return $this;
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>               $query
     * @param Collection<array-key, string> $columns
     * @param 'asc'|'desc'                  $direction
     */
    private function applyColumnSort(
        Builder $query,
        Collection $columns,
        string $property,
        string $direction,
    ): void {
        $relation = $columns->has($property) ? ColumnSelector::relation($property) : null;

        if ($relation !== null) {
            [$name, $column] = $relation;
            $this->applyRelationSort($query, $name, $column, $direction);

            return;
        }

        $column = $columns->get($property);

        // Only a model declaration can authorize a literal key such as metadata->section.name.
        if ($column !== null && ! Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $column)) {
            $query->orderBy($column, $direction);

            return;
        }

        if ($column === null) {
            // Older URLs used dots for JSON paths.
            $column = ColumnSelector::json(str_replace('.', '->', $property));

            if (! $columns->containsStrict($column) && ! $columns->has(Str::before($column, '->'))) {
                return;
            }
        }

        $query->orderBy(static::sanitize($column), $direction);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     * @param 'asc'|'desc'    $direction
     */
    private function applyRelationSort(Builder $query, string $name, string $column, string $direction): void
    {
        $relation = $query->getModel()->isRelation($name) ? $query->getRelation($name) : null;
        $sortable = $relation instanceof HasOne
            || ($relation instanceof BelongsTo && ! $relation instanceof MorphTo);

        if (! $sortable) {
            throw new LogicException(sprintf(
                'Sort [%s.%s] requires a HasOne or BelongsTo relationship or a custom Sort.',
                $name,
                $column,
            ));
        }

        $related = $relation->getRelationExistenceQuery($relation->getRelated()->newQuery(), $query)
            ->mergeConstraintsFrom($relation->getQuery());

        $this->copyRelationOrder($related, $relation->getBaseQuery());
        $column = $related->qualifyColumn(ColumnSelector::json($column));

        $query->orderBy($related->select($column)->limit(1), $direction);
    }

    /**
     * Like mergeConstraintsFrom, qualify columns against the alias Laravel assigns to self-relations.
     *
     * @param Builder<covariant Model> $related
     */
    private function copyRelationOrder(Builder $related, QueryBuilder $source): void
    {
        $from = $source->from;
        $to = $related->getModel()->getTable();

        foreach ($source->orders ?? [] as $order) {
            if (is_string($from) && $from !== $to && is_string($order['column'] ?? null)) {
                $order['column'] = Str::replaceStart($from.'.', $to.'.', $order['column']);
            }

            $related->getQuery()->orders[] = $order;
        }

        $related->getQuery()->addBinding($source->getRawBindings()['order'], 'order');
    }

    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    private function applyCustomSort(Builder $query, string $sort, string $property, string $direction): void
    {
        $handler = resolve($sort);

        if (! $handler instanceof Sort) {
            throw new LogicException(sprintf('Sort handler [%s] must implement [%s].', $sort, Sort::class));
        }

        $handler($query, $property, $direction);
    }

    /**
     * Check the named sort. Without a property, check whether the sort list is empty.
     */
    public function isSort(?string $property = null): bool
    {
        return $property === null ? $this->sorts === [] : isset($this->sorts[$property]);
    }

    /**
     * Toggle the sort key. Start with ascending order.
     */
    public function revertSort(string $property): string
    {
        return $this->getSort($property) === 'asc'
            ? '-'.$property
            : $property;
    }

    /**
     * Return asc for an explicit ascending sort key and desc otherwise.
     */
    public function getSort(string $property): string
    {
        return $this->sorts[$property] ?? 'desc';
    }

    /**
     * Read a filter value by key, with dot notation for nested values.
     *
     * @return mixed
     */
    public function getFilter(string $property)
    {
        return Arr::get($this->request->input('filter', []), $property);
    }
}
