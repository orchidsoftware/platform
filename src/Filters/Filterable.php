<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Contracts\FilterGroup;
use ReflectionClass;

trait Filterable
{
    /**
     * Apply the filter to the given query.
     *
     * @param Builder<static>                       $query
     * @param iterable<Filter|class-string<Filter>> $filters
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function filtersApply(
        Builder $query,
        iterable $filters = [],
        ?Request $request = null,
    ): Builder {
        foreach ($filters as $filter) {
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
     * Apply the filter to the given selection.
     *
     * @param Builder<static>                       $query
     * @param class-string<FilterGroup>|FilterGroup $class
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function filtersApplySelection(
        Builder $query,
        $class,
        ?Request $request = null,
    ): Builder {
        /** @var FilterGroup $selection */
        $selection = is_object($class) ? $class : resolve($class);

        return $this->filtersApply($query, $selection->filters(), $request);
    }

    /**
     * @param Builder<static>                                                                  $builder
     * @param iterable<Filter|class-string<Filter>>|class-string<FilterGroup>|FilterGroup|null $kit
     * @param array<string, class-string<Filter>>|null                                         $filterableBy
     * @param array<int|string, string>|null                                                   $sortableBy
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function filters(
        Builder $builder,
        mixed $kit = null,
        ?HttpFilter $httpFilter = null,
        ?array $filterableBy = null,
        ?array $sortableBy = null,
    ): Builder {
        $httpFilter = ($httpFilter ?? new HttpFilter)->withOptions($filterableBy, $sortableBy);
        $httpFilter->build($builder);

        if ($kit === null) {
            return $builder;
        }

        return is_iterable($kit)
            ? $this->filtersApply($builder, $kit, $httpFilter->request())
            : $this->filtersApplySelection($builder, $kit, $httpFilter->request());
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

    /**
     * Return the model's allowed filters and sort columns.
     *
     * @return Collection<string, Collection<array-key, string>>
     */
    public function getOptionsFilter(): Collection
    {
        return collect([
            'allowedFilters' => collect($this->allowedFilterColumns(FilterableBy::class)),
            'allowedSorts'   => collect($this->allowedFilterColumns(SortableBy::class)),
        ]);
    }

    /**
     * Use the nearest declaration, including an explicitly empty list.
     *
     * @param class-string<FilterableBy|SortableBy> $attribute
     *
     * @return array<array-key, string>
     */
    private function allowedFilterColumns(string $attribute): array
    {
        $class = new ReflectionClass($this);

        while ($class !== false) {
            $attributes = $class->getAttributes($attribute);

            if ($attributes !== []) {
                return $attributes[0]->newInstance()->columns;
            }

            $class = $class->getParentClass();
        }

        return [];
    }
}
