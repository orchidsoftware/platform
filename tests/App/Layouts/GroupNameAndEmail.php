<?php

namespace Orchid\Tests\App\Layouts;

use Orchid\Screen\Filter;
use Orchid\Screen\Layouts\Selection;
use Orchid\Tests\App\Filters\EmailFilter;
use Orchid\Tests\App\Filters\NameFilter;

class GroupNameAndEmail extends Selection
{
    /**
     * @return class-string<Filter>[]
     */
    public function filters(): array
    {
        return [
            NameFilter::class,
            EmailFilter::class,
        ];
    }
}
