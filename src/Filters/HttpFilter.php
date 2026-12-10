<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    /**
     * @var Request
     */
    protected $request;

    /**
     * Collection of filters extracted from the request.
     *
     * @var Collection<string, mixed>
     */
    protected $filters;

    /**
     * Collection of sorts extracted from the request.
     *
     * @var Collection<array-key, string>
     */
    protected $sorts;

    /**
     * Model options and allowed params.
     *
     * @var Collection<string, Collection<array-key, string>>
     */
    protected $options;

    /**
     * HttpFilter constructor.
     *
     * @param Request|null $request The request object to use. If null, use the default request object.
     */
    public function __construct(?Request $request = null)
    {
        $this->request = $request ?? request();

        // Extract filters from the request
        $this->filters = $this->request->collect('filter');

        // Replacing a field's direction keeps its first position.
        $this->sorts = $this->request->collect('sort')
            ->filter(static fn (mixed $sort): bool => is_string($sort))
            ->mapWithKeys(static fn (string $sort): array => [ltrim($sort, '-') => $sort])
            ->values();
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
            ->map(fn ($filter, string $column) => app()->make($filter, ['column' => $column]));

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
            $property = ltrim($sort, '-');
            $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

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

        // Match the declared spelling first. Older URLs used dots for JSON paths.
        $column = $columns->get($property, fn () => ColumnSelector::json(str_replace('.', '->', $property)));
        $declared = $columns->containsStrict($column);

        if (! $declared && ! $columns->has(Str::before($column, '->'))) {
            return;
        }

        // Explicit declarations may use quoted identifiers and literal JSON keys.
        if (! $declared || Str::isMatch(self::VALID_COLUMN_NAME_REGEX, $column)) {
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
        $column = $related->qualifyColumn(ColumnSelector::json($column));

        $query->orderBy($related->select($column)->limit(1), $direction);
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
        if ($property === null) {
            return $this->sorts->isEmpty();
        }

        return $this->sorts->search($property, true) !== false
            || $this->sorts->search('-'.$property, true) !== false;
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
        return $this->sorts->search($property, true) !== false
            ? 'asc'
            : 'desc';
    }

    /**
     * Read a filter value by key, with dot notation for nested values.
     *
     * @return mixed
     */
    public function getFilter(string $property)
    {
        return $this->filters->get($property, fn () => data_get($this->filters, $property));
    }
}
