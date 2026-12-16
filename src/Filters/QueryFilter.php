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
     * @template TModel of Model
     *
     * @param Builder<TModel> $builder
     *
     * @return Builder<TModel>
     */
    abstract public function run(Builder $builder): Builder;

    public function shouldApply(): bool
    {
        return true;
    }

    /** Match any request key, including wildcard paths such as addresses.*.city. */
    protected function matches(string ...$parameters): bool
    {
        return $this->request->hasAny($parameters)
            || $this->request->collect()
                ->dot()
                ->keys()
                ->contains(fn (string $name) => Str::of($name)->is($parameters));
    }
}
