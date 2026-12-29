<?php

namespace App\Orchid\Layouts\Examples;

use Orchid\Screen\Actions\Menu;
use Orchid\Screen\Layouts\TabMenu;

class TabMenuExample extends TabMenu
{
    /**
     * Get the menu elements to be displayed.
     *
     * @return Menu[]
     */
    protected function navigations(): iterable
    {
        return [
            Menu::make('Layouts Overview')
                ->route('orchid.example.layouts'),

            Menu::make('Get Started')
                ->route('orchid.main'),

            Menu::make('Documentation')
                ->url('https://orchid.software/en/docs'),

            Menu::make('Example Screen')
                ->route('orchid.example')
                ->badge(fn (): int => 6),
        ];
    }
}
