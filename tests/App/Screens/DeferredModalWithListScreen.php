<?php

declare(strict_types=1);

namespace Orchid\Tests\App\Screens;

use Illuminate\Database\Eloquent\Collection;
use Orchid\Platform\Models\User;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Layout;
use Orchid\Screen\LayoutFactory;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;

class DeferredModalWithListScreen extends Screen
{
    private bool $showModal = true;

    /** @return array{entries: Collection<int, User>} */
    public function query(): array
    {
        return ['entries' => User::all()];
    }

    /** @return list<Layout> */
    public function layout(): array
    {
        return [
            LayoutFactory::table('entries', [TD::make('name')]),
            LayoutFactory::modal('edit-entry', LayoutFactory::rows([Input::make('entries.internal')]))
                ->canSee(false)
                ->deferred('loadEntry'),
            LayoutFactory::modal('edit-entry', LayoutFactory::rows([Input::make('entries.name')]))
                ->canSee($this->showModal)
                ->deferred('loadEntry'),
        ];
    }

    /** @return array{entries: User} */
    public function loadEntry(User $entry): array
    {
        return ['entries' => $entry];
    }

    /** @return array{entries: User} */
    public function loadHiddenEntry(User $entry): array
    {
        $this->showModal = false;

        return $this->loadEntry($entry);
    }
}
