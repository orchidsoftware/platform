<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
     * Allow JSON path segments and numeric array indexes in URL sorts.
     */
    private const string VALID_JSON_SELECTOR_REGEX =
        '/\A[A-Za-z_-][A-Za-z0-9_-]*(?:->(?:[A-Za-z0-9_-]+|\[[0-9]+\])(?:\[[0-9]+\])*)+\z/';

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
        abort_unless(
            preg_match(self::VALID_COLUMN_NAME_REGEX, $column) === 1
                || preg_match(self::VALID_JSON_SELECTOR_REGEX, $column) === 1,
            Response::HTTP_BAD_REQUEST,
        );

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
        $allowedSorts = $this->options->get('allowedSorts');

        if ($this->sorts->isEmpty() || $allowedSorts->isEmpty()) {
            return $this;
        }

        [$customSorts, $columns] = $allowedSorts->partition(
            static fn (string $sort, int|string $key): bool => is_string($key),
        );

        // Native Laravel selectors may contain literal dots in JSON keys.
        $columns = $columns->map(
            static fn (string $column): string => str_contains($column, '.') && ! str_contains($column, '->')
                ? self::normalizeSortSelector($column)
                : $column,
        );

        $this->sorts->each(function (string $sort) use ($builder, $columns, $customSorts) {
            $property = ltrim($sort, '-');
            $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
            $customSort = $customSorts->get($property);

            if ($customSort !== null) {
                $this->applyCustomSort($builder, $customSort, $property, $direction);

                return;
            }

            $column = $columns->containsStrict($property)
                ? $property
                : self::normalizeSortSelector($property);
            $declared = $columns->containsStrict($column);

            if (! $declared && ! $columns->containsStrict(Str::before($column, '->'))) {
                return;
            }

            // Laravel handles extended syntax for explicitly declared selectors.
            $column = $declared && preg_match(self::VALID_COLUMN_NAME_REGEX, $column) !== 1
                ? $column
                : static::sanitize($column);

            $builder->orderBy($column, $direction);
        });

        return $this;
    }

    private static function normalizeSortSelector(string $property): string
    {
        return Str::of($property)
            ->replaceMatches('/\.(0|[1-9][0-9]*)(?=\.|->|\z)/', '[$1]')
            ->replaceMatches('/\A([A-Za-z0-9_-]+)\[/', '$1->[')
            ->replace('.', '->')
            ->toString();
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
