<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Orchid\Filters\Contracts\FilterRenderer as Renderer;
use Orchid\Filters\Filter;
use Orchid\Screen\Contracts\Fieldable;

final class FilterRenderer implements Renderer
{
    public function render(Filter $filter): string
    {
        /** @var iterable<Fieldable> $fields */
        $fields = $filter->display();
        $fields = collect($fields)->map(fn (Fieldable $field) => $field->set('form', 'filters'));

        return (new Builder($fields, new Repository($filter->query())))->generateForm();
    }
}
