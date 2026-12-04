<?php

declare(strict_types=1);

namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Platform\Models\Role;
use Orchid\Screen\Fields\Select;

class RoleFilter extends Filter
{
    /**
     * The query parameter containing the selected role.
     */
    private const string ROLE_PARAMETER = 'role';

    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return __('Roles');
    }

    public function parameters(): array
    {
        return [self::ROLE_PARAMETER];
    }

    public function run(Builder $builder): Builder
    {
        return $builder->whereHas(
            'roles',
            fn (Builder $query) => $query->where('id', $this->request->input(self::ROLE_PARAMETER))
        );
    }

    /**
     * Get the display fields.
     *
     * @return list<Select>
     */
    public function display(): array
    {
        return [
            Select::make(self::ROLE_PARAMETER)
                ->fromModel(Role::class, 'name')
                ->empty()
                ->value($this->request->input(self::ROLE_PARAMETER))
                ->title(__('Roles')),
        ];
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        $role = Role::find($this->request->input(self::ROLE_PARAMETER));

        return $this->name().': '.($role->name ?? '');
    }
}
