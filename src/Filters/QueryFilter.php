<?php

declare(strict_types=1);

namespace Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class QueryFilter
{
    /** @var Request */
    public $request;

    public function __construct()
    {
        $this->request = request();
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder
     *
     * @return Builder<TModel>
     */
    public function filter(Builder $builder): Builder
    {
        return $builder->when($this->shouldApply(), fn (Builder $builder) => $this->run($builder));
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
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder
     *
     * @return Builder<TModel>
     */
    abstract public function run(Builder $builder): Builder;

    public function shouldApply(): bool
    {
        $parameters = $this->parameters();

        return $parameters === []
            || $this->request->hasAny($parameters)
            || $this->request->collect()
                ->dot()
                ->keys()
                ->contains(fn (string $name) => Str::of($name)->is($parameters));
    }
}
