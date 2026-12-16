<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Traversable;

/**
 * @phpstan-type FilterItem QueryFilter|class-string<QueryFilter>
 * @phpstan-type FilterSet iterable<FilterItem>|class-string<Traversable<array-key, FilterItem>>
 */
trait Filterable
{
    /**
     * @param Builder<static>                               $builder
     * @param FilterSet|null                                $filters
     * @param array<string, class-string<QueryFilter>>|null $filterableBy
     * @param array<int|string, string>|null                $sortableBy
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function filter(
        Builder $builder,
        iterable|string|null $filters = null,
        ?HttpFilter $httpFilter = null,
        ?array $filterableBy = null,
        ?array $sortableBy = null,
    ): Builder {
        $httpFilter = ($httpFilter ?? new HttpFilter)->withOptions($filterableBy, $sortableBy);
        $httpFilter->build($builder);

        return $filters === null
            ? $builder
            : $this->applyFilters($builder, $filters, $httpFilter->request());
    }

    /**
     * Apply only the supplied filters, skipping automatic column filters and sorting.
     *
     * @param Builder<static> $query
     * @param FilterSet       $filters
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function applyFilters(
        Builder $query,
        iterable|string $filters,
        ?Request $request = null,
    ): Builder {
        foreach ($this->resolveFilters($filters) as $filter) {
            $filter = is_string($filter) ? resolve($filter) : $filter;

            // A caller may reuse the same filter instance with a different request.
            $original = $filter->request;
            $filter->request = $request ?? $original;

            try {
                $query = $filter->filter($query);
            } finally {
                $filter->request = $original;
            }
        }

        return $query;
    }

    /**
     * @param FilterSet $filters
     *
     * @return iterable<FilterItem>
     */
    private function resolveFilters(iterable|string $filters): iterable
    {
        return is_string($filters) ? resolve($filters) : $filters;
    }

    /**
     * @param Builder<static> $builder
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function defaultSort(Builder $builder, string $column, string $direction = 'asc')
    {
        if (empty($builder->getQuery()->orders)) {
            // @phpstan-ignore argument.type (Laravel normalizes and validates sort directions.)
            $builder->orderBy($column, $direction);
        }

        return $builder;
    }
}
