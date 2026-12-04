<?php

namespace App\Orchid\Screens\Examples;

use App\Orchid\Layouts\Examples\ExampleElements;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Fields\Group;
use Orchid\Screen\Screen;
use Orchid\Support\Color;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExampleActionsScreen extends Screen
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
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Actions Form Controls';
    }

    /**
     * @return string|null
     */
    public function description(): ?string
    {
        return 'Examples for creating a wide variety of forms.';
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
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(): iterable
    {
        $exampleAction = 'buttonClickProcessing';
        $submitLabel = 'Submit';

        return [
            ExampleElements::class,
            Layout::rows([
                Group::make([
                    Button::make('Primary')->method($exampleAction)->type(Color::PRIMARY),
                    Button::make('Secondary')->method($exampleAction)->type(Color::SECONDARY),
                    Button::make('Success')->method($exampleAction)->type(Color::SUCCESS),
                    Button::make('Danger')->method($exampleAction)->type(Color::DANGER),
                    Button::make('Warning')->method($exampleAction)->type(Color::WARNING),
                    Button::make('Info')->method($exampleAction)->type(Color::INFO),
                    Button::make('Light')->method($exampleAction)->type(Color::LIGHT),
                    Button::make('Dark')->method($exampleAction)->type(Color::DARK),
                    Button::make('Default')->method($exampleAction)->type(Color::BASIC),
                    Button::make('Link')->method($exampleAction)->type(Color::LINK),
                ])->autoWidth(),

                Group::make([
                    Link::make('Basic Link')->href('#'),
                    Link::make('Open new window')->href('#')->target('_blank'),
                    Link::make('Download File')->href('#')->download(),
                ])->autoWidth(),
            ]),

            Layout::block(Layout::rows([
                Group::make([
                    DropDown::make('Dropdown for Buttons')
                        ->icon('bs.three-dots-vertical')
                        ->list([
                            Button::make('Action')->method($exampleAction),
                            Button::make('Another action')->method($exampleAction),
                            Button::make('Something else here')->method($exampleAction),
                        ]),

                    DropDown::make('Dropdown for Links')
                        ->icon('bs.three-dots-vertical')
                        ->list([
                            Link::make('Action')->href('#'),
                            Link::make('Another action')->href('#'),
                            Link::make('Something else here')->href('#'),
                        ]),
                ])->autoWidth(),
            ]))
                ->title('Dropdowns')
                ->description('Contextual overlays for displaying lists of links and buttons'),

            Layout::block(Layout::rows([
                Group::make([
                    Button::make($submitLabel)->type(Color::PRIMARY)->disabled(),
                    Button::make($submitLabel)->disabled(),
                ])->autoWidth(),
            ]))
                ->title('Disabled state')
                ->description('A disabled button is unusable and un-clickable.'),

            Layout::block(Layout::rows([
                Button::make($submitLabel)
                    ->method($exampleAction)
                    ->confirm('Communicating the consequences of the decision.'),
            ]))
                ->title('Confirm Dialog')
                ->description('Confirm Dialog is a modal Dialog used to confirm user actions.'),

            Layout::block(Layout::rows([
                Button::make('Button')
                    ->icon('bs.box-arrow-up-right')
                    ->method($exampleAction),
            ]))
                ->title('Icons Button')
                ->description(
                    'This type of button is often used to save space on a user interface '.
                    'and make the action more visually appealing.'
                ),

            Layout::block(Layout::rows([
                Button::make('Download')
                    ->icon('bs.download')
                    ->method('export')
                    ->rawClick(),
            ]))
                ->title('Download Button')
                ->description(
                    'This button is typically used when a user wants to download a file, '.
                    'such as a document or an image, to their local device.'
                ),

            Layout::block(Layout::rows([
                Button::make('Google')
                    ->action('https://google.com'),
            ]))
                ->title('Custom Route')
                ->description(
                    'The form is always sent by POST request, but the endpoint can be defined'
                ),

        ];
    }

    /**
     * @return void
     */
    public function buttonClickProcessing(): void
    {
        Toast::warning('Click Processing');
    }

    /**
     * @return StreamedResponse
     */
    public function export()
    {
        return response()->streamDownload(function () {
            $csv = new \SplFileObject('php://output', 'w');

            foreach ([
                ['header:col1', 'header:col2', 'header:col3'],
                ['row1:col1', 'row1:col2', 'row1:col3'],
                ['row2:col1', 'row2:col2', 'row2:col3'],
                ['row3:col1', 'row3:col2', 'row3:col3'],
            ] as $row) {
                $csv->fputcsv($row, escape: '');
            }
        }, 'File-name.csv');
    }
}
