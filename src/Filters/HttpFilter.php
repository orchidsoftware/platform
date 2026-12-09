<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
     * Regular expression to validate column names. Column names can contain
     * alphanumeric characters and underscores (`_`), but can't start with a number.
     */
    private const string VALID_COLUMN_NAME_REGEX = '/^(?![\d])[A-Za-z0-9_>-]*$/';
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
        $this->filters = $this->request->collect('filter')->filter(fn ($item) => $item !== null);

        // Extract sorts from the request
        $this->sorts = collect($this->request->collect('sort'));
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
        // @phpstan-ignore argument.type (abort_unless() accepts the result of preg_match().)
        abort_unless(preg_match(self::VALID_COLUMN_NAME_REGEX, $column), Response::HTTP_BAD_REQUEST);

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
     * @param Builder<covariant Model> $builder The Eloquent query builder to apply sorts to.
     *
     * @return HttpFilter This HttpFilter instance.
     */
    protected function addSortsToQuery(Builder $builder)
    {
        if ($this->sorts->isEmpty()) {
            return $this;
        }

        $allowedSorts = $this->options->get('allowedSorts');
        $excludedSorts = $this->options->get('excludedSorts', collect());
        [$customSorts, $columns] = $allowedSorts->partition(
            static fn (string $sort, int|string $key): bool => is_string($key),
        );

        $wildcard = $columns->containsStrict('*');
        $prefix = $wildcard ? $this->wildcardSortPrefix($builder->getQuery()) : '';

        if ($wildcard) {
            $columns = $this->visibleSortColumns($builder->getModel(), $customSorts);
            $customSorts = $customSorts->only($columns->all());
        }

        $this->sorts->each(function (string $sort) use (
            $builder,
            $columns,
            $customSorts,
            $excludedSorts,
            $wildcard,
            $prefix,
        ) {
            $property = ltrim($sort, '-');
            $key = Str::before(Str::before($property, '.'), '->');

            if ($excludedSorts->containsStrict($property) || $excludedSorts->containsStrict($key)) {
                return;
            }

            $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
            $customSort = $customSorts->get($property);

            if ($customSort !== null) {
                $this->applyCustomSort($builder, $customSort, $property, $direction);

                return;
            }

            if ($prefix !== null && $columns->containsStrict($wildcard ? $property : $key)) {
                $column = static::sanitize(str_replace('.', '->', $property));
                $builder->orderBy($prefix.$column, $direction);
            }
        });

        return $this;
    }

    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    private function applyCustomSort(Builder $query, string $sort, string $property, string $direction): void
    {
        $handler = app()->make($sort);

        if (! $handler instanceof Sort) {
            throw new LogicException(sprintf('Sort handler [%s] must implement [%s].', $sort, Sort::class));
        }

        $handler($query, $property, $direction);
    }

    private function wildcardSortPrefix(QueryBuilder $query): ?string
    {
        if (! is_string($query->from)) {
            return empty($query->joins) ? '' : null;
        }

        preg_match('/\\s+as\\s+(?<alias>.+)$/i', $query->from, $table);

        return ($table['alias'] ?? $query->from).'.';
    }

    /**
     * @param Collection<array-key, string> $customSorts
     *
     * @return Collection<int, string>
     */
    private function visibleSortColumns(Model $model, Collection $customSorts): Collection
    {
        $connection = $model->getConnection();
        $postgres = $connection->getDriverName() === 'pgsql';
        $columns = collect($connection->getSchemaBuilder()->getColumns($model->getTable()))
            ->reject(fn (array $column): bool => $postgres
                && $column['type_name'] === 'json'
                && ! $customSorts->has($column['name']))
            ->map(static fn (array $column): string => $column['name'])
            ->diff($model->getHidden());

        $visible = $model->getVisible();

        return $visible === [] ? $columns : $columns->intersect($visible);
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
        return Arr::get($this->filters, $property);
    }
}
