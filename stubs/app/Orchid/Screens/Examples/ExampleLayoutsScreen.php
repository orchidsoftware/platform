<?php

namespace App\Orchid\Screens\Examples;

use App\Orchid\Layouts\Examples\TabMenuExample;
use Orchid\Screen\Action;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class ExampleLayoutsScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array<string, mixed>
     */
    public function query(): iterable
    {
        return [];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'Layout Overview';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'A guide to designing and implementing layout options, from basics to advanced.';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [];
    }

    /**
     * The screen's layout elements.
     *
     * @throws \Throwable
     */
    public function layout(): iterable
    {
        $demoBlockView = 'orchid::dummy.block';

        return [

            Layout::block(Layout::view($demoBlockView))
                ->title('Block Header')
                ->description('Excellent description that editing or views in block'),

            Layout::tabs([
                'Example Tab 1' => Layout::view($demoBlockView),
                'Example Tab 2' => Layout::view($demoBlockView),
                'Example Tab 3' => Layout::view($demoBlockView),
            ]),

            TabMenuExample::class,
            Layout::view($demoBlockView),

            Layout::columns([
                Layout::view($demoBlockView),
                Layout::view($demoBlockView),
                Layout::view($demoBlockView),
            ]),

            Layout::accordion([
                'Collapsible Group Item #1' => Layout::view($demoBlockView),
                'Collapsible Group Item #2' => Layout::view($demoBlockView),
                'Collapsible Group Item #3' => Layout::view($demoBlockView),
            ]),

        ];
    }
}
