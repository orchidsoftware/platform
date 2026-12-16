<?php

namespace App\Orchid\Layouts\User;

use App\Orchid\Filters\RoleFilter;
use Orchid\Screen\Layouts\Selection;

class UserFiltersLayout extends Selection
{
    public function filters(): iterable
    {
        return [
            RoleFilter::class,
        ];
    }
}
