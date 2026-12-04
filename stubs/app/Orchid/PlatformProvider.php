<?php

declare(strict_types=1);

namespace App\Orchid;

use Orchid\Access\PermissionGroup;
use Orchid\Platform\Orchid;
use Orchid\Platform\OrchidServiceProvider;
use Orchid\Screen\Actions\Menu;
use Orchid\Support\Color;

class PlatformProvider extends OrchidServiceProvider
{
    /**
     * The permission to manage roles.
     */
    private const string MANAGE_ROLES_PERMISSION = 'orchid.roles';

    /**
     * The permission to manage users.
     */
    private const string MANAGE_USERS_PERMISSION = 'orchid.users';

    /**
     * Bootstrap the application services.
     *
     * @param Orchid $orchid
     *
     * @return void
     */
    public function boot(Orchid $orchid): void
    {
        parent::boot($orchid);

        // ...
    }

    /**
     * Register the application menu.
     *
     * @return Menu[]
     */
    public function menu(): array
    {
        return [
            Menu::make('Get Started')
                ->icon('bs.book')
                ->title('Navigation')
                ->route(config('orchid.index')),

            Menu::make('Sample Screen')
                ->icon('bs.collection')
                ->route('orchid.example')
                ->badge(fn () => 6),

            Menu::make('Form Elements')
                ->icon('bs.card-list')
                ->route('orchid.example.fields')
                ->active('*/examples/form/*'),

            Menu::make('Layouts Overview')
                ->icon('bs.window-sidebar')
                ->route('orchid.example.layouts'),

            Menu::make('Grid System')
                ->icon('bs.columns-gap')
                ->route('orchid.example.grid'),

            Menu::make('Charts')
                ->icon('bs.bar-chart')
                ->route('orchid.example.charts'),

            Menu::make('Cards')
                ->icon('bs.card-text')
                ->route('orchid.example.cards')
                ->divider(),

            Menu::make(__('Users'))
                ->icon('bs.people')
                ->route('orchid.users')
                ->permission(self::MANAGE_USERS_PERMISSION)
                ->title(__('Access Controls')),

            Menu::make(__('Roles'))
                ->icon('bs.shield')
                ->route('orchid.roles')
                ->permission(self::MANAGE_ROLES_PERMISSION)
                ->divider(),

            Menu::make('Documentation')
                ->title('Docs')
                ->icon('bs.box-arrow-up-right')
                ->url('https://orchid.software/en/docs')
                ->target('_blank'),

            Menu::make('Changelog')
                ->icon('bs.box-arrow-up-right')
                ->url('https://github.com/orchidsoftware/platform/blob/master/CHANGELOG.md')
                ->target('_blank')
                ->badge(fn () => Orchid::version(), Color::DARK),
        ];
    }

    /**
     * Register permissions for the application.
     *
     * @return PermissionGroup[]
     */
    public function permissions(): array
    {
        return [
            PermissionGroup::make(__('System'))
                ->add(self::MANAGE_ROLES_PERMISSION, __('Roles'))
                ->add(self::MANAGE_USERS_PERMISSION, __('Users')),
        ];
    }
}
