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
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\Includable;
use Orchid\Filters\Attributes\SortableBy;
use ReflectionClass;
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
     * Filters and sorts allowed by the model.
     *
     * @var Collection<string, Collection<array-key, string>>
     */
    protected $options;

    /** @var Collection<string, Collection<int|string, string>>|null */
    private ?Collection $overrides = null;

    public function __construct(?Request $request = null)
    {
        $this->request = $request ?? request();
    }

    public function request(): Request
    {
        return $this->request;
    }

    /**
     * Read the requested order when applying the query or rendering a table header.
     *
     * @return Collection<array-key, 'asc'|'desc'>
     */
    private function requestedSorts(): Collection
    {
        $sorts = collect();

        // Reassigning a key preserves its first position and uses its last direction.
        foreach ($this->request->collect('sort') as $sort) {
            if (! is_string($sort)) {
                continue;
            }

            $sorts->put(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc');
        }

        return $sorts;
    }

    /**
     * Override only the lists supplied for this query, including empty lists.
     *
     * @param array<string, class-string<QueryFilter>>|null $filterableBy
     * @param array<int|string, string>|null                $sortableBy
     * @param list<string>|null                             $includable
     */
    public function withOptions(
        ?array $filterableBy = null,
        ?array $sortableBy = null,
        ?array $includable = null,
    ): static {
        if ($filterableBy === null && $sortableBy === null && $includable === null) {
            return $this;
        }

        $filter = clone $this;
        $filter->overrides = collect([
            'allowedFilters'  => $filterableBy,
            'allowedSorts'    => $sortableBy,
            'allowedIncludes' => $includable,
        ])->whereNotNull()->map(collect(...))->union($this->overrides ?? []);

        return $filter;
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
        $model = $builder->getModel();

        $this->options = collect([
            'allowedFilters' => $this->allowedValues($model, FilterableBy::class),
            'allowedSorts'   => $this->allowedValues($model, SortableBy::class),
        ]);

        if ($this->overrides instanceof Collection) {
            $this->options = $this->options->replace($this->overrides);
        }

        $this
            ->addFiltersToQuery($builder)
            ->addSortsToQuery($builder);

        $includes = $this->includes($model);

        if ($includes !== []) {
            // Eloquent adds parent paths for nested includes. Keep their existing constraints.
            $existing = $builder->getEagerLoads();
            $builder->with($includes);
            $builder->setEagerLoads($existing + $builder->getEagerLoads());
        }

        return $builder;
    }

    /**
     * @return list<string>
     */
    public function includes(Model $model): array
    {
        $include = $this->request->input('include');

        if (! is_string($include) || $include === '') {
            return [];
        }

        $allowed = $this->overrides?->get('allowedIncludes')
            ?? $this->allowedValues($model, Includable::class);

        $requested = Str::of($include)->explode(',')
            ->map(static fn (string $path): string => trim($path));

        return array_values($allowed->intersect($requested)->all());
    }

    /**
     * Use the nearest declaration, including an explicitly empty list.
     *
     * @param class-string<FilterableBy|SortableBy|Includable> $attribute
     *
     * @return Collection<array-key, string>
     */
    private function allowedValues(Model $model, string $attribute): Collection
    {
        $class = new ReflectionClass($model);

        while ($class !== false) {
            $attributes = $class->getAttributes($attribute);

            if ($attributes !== []) {
                $instance = $attributes[0]->newInstance();

                return collect($instance instanceof Includable ? $instance->relations : $instance->columns);
            }

            $class = $class->getParentClass();
        }

        return collect();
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

        $filters = $allowedFilters->map(
            static fn ($filter, string $column) => app()->make($filter, ['column' => $column]),
        );

        // @phpstan-ignore method.notFound (The scope is supplied by Filterable.)
        $builder->filterOnly($filters, $this->request);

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
        $sorts = $this->requestedSorts();

        if ($sorts->isEmpty() || $allowedSorts->isEmpty()) {
            return $this;
        }

        [$customSorts, $columns] = $allowedSorts->partition(
            static fn (string $sort, int|string $key): bool => is_string($key),
        );

        $columns = $columns->mapWithKeys(
            static fn (string $property): array => [
                $property => ColumnPath::normalizeJsonPath($property),
            ],
        );

        foreach ($sorts as $property => $direction) {
            $property = (string) $property;
            $customSort = $customSorts->get($property);

            if ($customSort !== null) {
                $handler = resolve($customSort);
                $handler($builder, $property, $direction);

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
        $column = $columns->get($property);

        if ($column === null) {
            // Older URLs used dots for JSON paths. Never interpret them as undeclared relations.
            $column = ColumnPath::normalizeJsonPath(str_replace('.', '->', $property));

            if (! $columns->containsStrict($column) && ! $columns->has(Str::before($column, '->'))) {
                return;
            }

            $query->orderBy(static::sanitize($column), $direction);

            return;
        }

        $path = ColumnPath::parseRelation($property);

        if ($path instanceof ColumnPath) {
            $this->applyRelationSort($query, $path, $direction);

            return;
        }

        // Exact matches come from the model. Honor custom sanitizers for standard column names.
        if (static::class !== self::class && Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $column)) {
            $column = static::sanitize($column);
        }

        $query->orderBy($column, $direction);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     * @param 'asc'|'desc'    $direction
     */
    private function applyRelationSort(Builder $query, ColumnPath $path, string $direction): void
    {
        $name = $path->relation;
        $relation = $query->getModel()->isRelation($name) ? $query->getRelation($name) : null;
        $sortable = $relation instanceof HasOne
            || ($relation instanceof BelongsTo && ! $relation instanceof MorphTo);

        if (! $sortable) {
            throw new LogicException(sprintf(
                'Sort [%s.%s] requires a HasOne or BelongsTo relationship or a custom sorter.',
                $name,
                $path->column,
            ));
        }

        $related = $relation->getRelationExistenceQuery($relation->getRelated()->newQuery(), $query)
            ->mergeConstraintsFrom($relation->getQuery());

        $this->copyRelationOrder($related, $relation->getBaseQuery());
        $column = $related->qualifyColumn($path->column);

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
     * Check the named sort. Without a property, check whether the sort list is empty.
     */
    public function isSort(?string $property = null): bool
    {
        $sorts = $this->requestedSorts();

        return $property === null ? $sorts->isEmpty() : $sorts->has($property);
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
        return $this->requestedSorts()->get($property, 'desc');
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
