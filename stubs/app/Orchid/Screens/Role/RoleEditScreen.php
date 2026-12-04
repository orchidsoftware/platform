<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Role;

use App\Orchid\Layouts\User\PermissionLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Orchid\Access\Permissions;
use Orchid\Platform\Models\Role;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class RoleEditScreen extends Screen
{
    /**
     * The route back to the role list.
     */
    private const string ROLE_LIST_ROUTE = 'orchid.roles';

    /**
     * @var Role|null
     */
    public $role;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array{
     *     role: Role,
     *     permission: Collection<string, Collection<int, array{
     *         slug: string,
     *         description: string,
     *         active: bool
     *     }>>
     * }
     */
    public function query(Role $role): iterable
    {
        return [
            'role'       => $role,
            'permission' => $role->statusOfPermissions(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'Edit Role';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Modify the privileges and permissions associated with a specific role.';
    }

    /**
     * The permissions required to access this screen.
     */
    public function permission(): ?iterable
    {
        return [
            'orchid.roles',
        ];
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            Button::make(__('Save'))
                ->icon('bs.check-circle')
                ->method('save'),

            Button::make(__('Remove'))
                ->icon('bs.trash3')
                ->method('remove')
                ->canSee($this->role->exists),
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return string[]|\Orchid\Screen\Layout[]
     */
    public function layout(): iterable
    {
        return [
            Layout::block([
                Layout::rows([
                    Input::make('role.name')
                        ->type('text')
                        ->max(255)
                        ->required()
                        ->title(__('Name'))
                        ->placeholder(__('Name'))
                        ->help(__('Role display name')),
                ]),
            ])
                ->title('Role')
                ->description(
                    'Defines a set of privileges that grant users access to various services '.
                    'and allow them to perform specific tasks or operations.'
                ),

            Layout::block([
                PermissionLayout::class,
            ])
                ->title('Permission/Privilege')
                ->description(
                    'A privilege is necessary to perform certain tasks and operations in an area.'
                ),
        ];
    }

    /**
     * @return RedirectResponse
     */
    public function save(Request $request, Role $role)
    {
        $request->validate([
            'role.name' => [
                'required',
                Rule::unique(Role::class, 'name')->ignore($role),
            ],
        ]);

        $role->fill($request->input('role'));

        $role->permissions = Permissions::fromEncodedForm($request->input('permissions'));

        $role->save();

        Toast::info(__('Role was saved'));

        return redirect()->route(self::ROLE_LIST_ROUTE);
    }

    /**
     * @throws \Exception
     *
     * @return RedirectResponse
     */
    public function remove(Role $role)
    {
        $role->delete();

        Toast::info(__('Role was removed'));

        return redirect()->route(self::ROLE_LIST_ROUTE);
    }
}
