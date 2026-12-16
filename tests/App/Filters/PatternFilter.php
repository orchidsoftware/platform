<?php

namespace Orchid\Tests\App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;

class PatternFilter extends Filter
{
    /** @param list<string> $patterns */
    public function __construct(private readonly array $patterns)
    {
        parent::__construct();
    }

    public function parameters(): array
    {
        return $this->patterns;
    }

    public function name(): string
    {
        return 'Pattern';
    }

    public function run(Builder $builder): Builder
    {
        return $builder->where('pattern', 'is enabled');
    }
}
