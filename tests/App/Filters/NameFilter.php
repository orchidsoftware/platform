<?php

namespace Orchid\Tests\App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class NameFilter extends Filter
{
    public function parameters(): array
    {
        return ['name'];
    }

    public function name(): string
    {
        return 'Name';
    }

    public function run(Builder $builder): Builder
    {
        return $builder->where('name', $this->request->input('name'));
    }

    /**
     * @return Field[]
     */
    public function display(): array
    {
        return [
            Input::make('name')
                ->value($this->request->input('name')),
        ];
    }
}
