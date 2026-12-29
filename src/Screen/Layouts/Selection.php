<?php

declare(strict_types=1);

namespace Orchid\Screen\Layouts;

use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use IteratorAggregate;
use Orchid\Filters\QueryFilter;
use Orchid\Screen\Filter;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;
use Traversable;

/**
 * @phpstan-type FilterItem QueryFilter|class-string<QueryFilter>
 *
 * @implements IteratorAggregate<array-key, FilterItem>
 */
abstract class Selection extends Layout implements IteratorAggregate
{
    /**
     * Drop-down filters.
     */
    public const TEMPLATE_DROP_DOWN = 'orchid::layouts.selection';

    /**
     * Line filters.
     */
    public const TEMPLATE_LINE = 'orchid::layouts.filter';

    public $template = self::TEMPLATE_DROP_DOWN;

    /**
     * @return Factory|View|mixed
     */
    public function build(Repository $repository)
    {
        $this->query = $repository;

        if (! $this->isSee()) {
            return null;
        }

        $filters = collect($this)
            ->map(static fn ($filter): QueryFilter => is_string($filter) ? resolve($filter) : $filter)
            ->whereInstanceOf(Filter::class)
            ->filter->isDisplay();

        if ($filters->isEmpty()) {
            return null;
        }

        return view($this->template, [
            'filters' => $filters,
            'chunk'   => ceil($filters->count() / 4),
        ]);
    }

    /**
     * @return array<FilterItem>|Traversable<array-key, FilterItem>
     */
    abstract public function filters(): iterable;

    public function getIterator(): Traversable
    {
        yield from $this->filters();
    }
}
