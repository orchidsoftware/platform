<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class QueryFilter
{
    /**
     * The request instance.
     *
     * @var Request
     */
    public $request;

    /**
     * Filter constructor.
     */
    public function __construct()
    {
        $this->request = request();
    }

    /**
     * Apply filter if the request parameters were satisfied.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder
     *
     * @return Builder<TModel>
     */
    public function filter(Builder $builder): Builder
    {
        return $builder->when($this->isApply(), fn (Builder $builder) => $this->run($builder));
    }

    /**
     * Return the request keys that activate the filter, or an empty array to always apply it.
     *
     * @return array<string>
     */
    public function parameters(): array
    {
        return [];
    }

    /**
     * Apply to a given Eloquent query builder.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder
     *
     * @return Builder<TModel>
     */
    abstract public function run(Builder $builder): Builder;

    /**
     * Whether there are suitable parameters in the query to apply the filter.
     */
    public function isApply(): bool
    {
        $parameters = $this->parameters();

        return $parameters === []
            || $this->request->hasAny($parameters)
            || $this->request->collect()
                ->dot()
                ->keys()
                ->filter(fn (string $name) => Str::of($name)->is($parameters))
                ->isNotEmpty();
    }
}
