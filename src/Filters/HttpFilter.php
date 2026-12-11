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
     * A column followed by optional JSON keys and numeric indexes, e.g. metadata->scores[0].
     */
    private const string VALID_COLUMN_NAME_REGEX = '/\A[a-z_][\w-]*(?:->(?:[\w-]+|\[\d+\])(?:\[\d+\])*)*\z/i';

    /**
     * The request used by both the table helpers and the Eloquent filters.
     */
    protected Request $request;

    /**
     * Sort directions in the order requested by the client.
     *
     * @var Collection<array-key, RequestedSort>
     */
    protected Collection $sorts;

    /**
     * Filters and sorts allowed by the model.
     *
     * @var Collection<string, Collection<array-key, string>>
     */
    protected $options;

    /**
     * Capture the current request unless the caller supplies one.
     */
    public function __construct(?Request $request = null)
    {
        $this->request = ($request ?? request())->duplicate();

        // Symfony duplicates the query and form bags, but Laravel keeps its JSON input separately.
        if ($this->request->isJson()) {
            $this->request->setJson(clone $this->request->json());
        }

        // Reassigning a key preserves its first position and uses its last direction.
        $this->sorts = $this->request->collect('sort')
            ->filter(static fn (mixed $sort): bool => is_string($sort))
            ->mapInto(RequestedSort::class)
            ->keyBy('property');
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
        abort_unless(Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $column), Response::HTTP_BAD_REQUEST);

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
        $allowedFilters = $this->options->get('allowedFilters');

        if ($allowedFilters->isEmpty()) {
            return $this;
        }

        $filters = $allowedFilters->map(function ($filter, string $column) {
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

        if ($this->sorts->isEmpty() || $allowedSorts->isEmpty()) {
            return $this;
        }

        [$customSorts, $columns] = $allowedSorts->partition(
            static fn (string $sort, int|string $key): bool => is_string($key),
        );

        $columns = $columns->mapWithKeys(
            static fn (string $property): array => [$property => ColumnSelector::json($property)],
        );

        foreach ($this->sorts as $sort) {
            $customSort = $customSorts->get($sort->property);

            if ($customSort !== null) {
                $this->applyCustomSort($builder, $customSort, $sort);

                continue;
            }

            $this->applyColumnSort($builder, $columns, $sort);
        }

        return $this;
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>               $query
     * @param Collection<array-key, string> $columns
     */
    private function applyColumnSort(Builder $query, Collection $columns, RequestedSort $sort): void
    {
        $column = $columns->get($sort->property);

        if ($column === null) {
            // Older URLs used dots for JSON paths. Never interpret them as undeclared relations.
            $column = ColumnSelector::json(str_replace('.', '->', $sort->property));

            if (! $columns->containsStrict($column) && ! $columns->has(Str::before($column, '->'))) {
                return;
            }

            $query->orderBy(static::sanitize($column), $sort->direction);

            return;
        }

        $selector = ColumnSelector::related($sort->property);

        if ($selector !== null) {
            $this->applyRelationSort($query, $selector, $sort->direction);

            return;
        }

        // Exact matches come from the model. Honor custom sanitizers for standard column names.
        if (static::class !== self::class && Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $column)) {
            $column = static::sanitize($column);
        }

        $query->orderBy($column, $sort->direction);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     * @param 'asc'|'desc'    $direction
     */
    private function applyRelationSort(Builder $query, ColumnSelector $selector, string $direction): void
    {
        $name = $selector->relation;
        $relation = $query->getModel()->isRelation($name) ? $query->getRelation($name) : null;
        $sortable = $relation instanceof HasOne
            || ($relation instanceof BelongsTo && ! $relation instanceof MorphTo);

        if (! $sortable) {
            throw new LogicException(sprintf(
                'Sort [%s.%s] requires a HasOne or BelongsTo relationship or a custom Sort.',
                $name,
                $selector->column,
            ));
        }

        $related = $relation->getRelationExistenceQuery($relation->getRelated()->newQuery(), $query)
            ->mergeConstraintsFrom($relation->getQuery());

        $this->copyRelationOrder($related, $relation->getBaseQuery());
        $column = $related->qualifyColumn($selector->column);

        $query->orderBy($related->select($column)->limit(1), $direction);
    }

    /**
     * Like mergeConstraintsFrom, qualify columns against the alias Laravel assigns to self-relations.
     *
     * @param Builder<covariant Model> $related
     */
    private function copyRelationOrder(Builder $related, QueryBuilder $source): void
    {
        if (empty($source->orders)) {
            return;
        }

        $from = $source->from;
        $to = $related->getModel()->getTable();

        foreach ($source->orders as $order) {
            if (is_string($from) && $from !== $to && is_string($order['column'] ?? null)) {
                $order['column'] = Str::replaceStart($from.'.', $to.'.', $order['column']);
            }

            $related->getQuery()->orders[] = $order;
        }

        $related->getQuery()->addBinding($source->getRawBindings()['order'], 'order');
    }

    /**
     * @param Builder<covariant Model> $query
     */
    private function applyCustomSort(Builder $query, string $class, RequestedSort $sort): void
    {
        $handler = resolve($class);

        if (! $handler instanceof Sort) {
            throw new LogicException(sprintf('Sort handler [%s] must implement [%s].', $class, Sort::class));
        }

        $handler($query, $sort->property, $sort->direction);
    }

    /**
     * Check the named sort. Without a property, check whether the sort list is empty.
     */
    public function isSort(?string $property = null): bool
    {
        return $property === null ? $this->sorts->isEmpty() : $this->sorts->has($property);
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
        return $this->sorts->get($property)->direction ?? 'desc';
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
