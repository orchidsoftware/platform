<?php

declare(strict_types=1);

namespace Orchid\Screen\Layouts;

use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use IteratorAggregate;
use Orchid\Filters\Filter;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;
use Traversable;

/**
 * @implements IteratorAggregate<array-key, Filter|class-string<Filter>>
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
            return;
        }

        $filters = collect($this)
            ->map(static fn ($filter) => is_string($filter) ? resolve($filter) : $filter)
            ->filter(fn (Filter $filter) => $filter->isDisplay());

        if ($filters->isEmpty()) {
            return;
        }

        return view($this->template, [
            'filters' => $filters,
            'chunk'   => ceil($filters->count() / 4),
        ]);
    }

    /**
     * @return array<Filter|class-string<Filter>>|Traversable<array-key, Filter|class-string<Filter>>
     */
    abstract public function filters(): iterable;

    public function getIterator(): Traversable
    {
        yield from $this->filters();
    }
}
