<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Orchid\Platform\Models\Role;
use Orchid\Platform\Models\User;
use Orchid\Platform\Orchid;
use Orchid\Screen\Actions\Menu;
use Orchid\Support\Facades\Orchid as OrchidFacade;
use Orchid\Tests\App\EmptyUserModel;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Class DashboardTest.
 */
class DashboardTest extends TestUnitCase
{
    public function testIsVersion(): void
    {
        $this->assertNotEmpty(OrchidFacade::version());
    }

    public function testOctaneRequestReceivedClearsDashboardMenu(): void
    {
        OrchidFacade::registerMenuElement(Menu::make('Request menu item'));
        $this->assertFalse(OrchidFacade::isEmptyMenu());

        Event::dispatch('Laravel\\Octane\\Events\\RequestReceived');

        $this->assertTrue(OrchidFacade::isEmptyMenu());
    }

    public function testIsModelDefault(): void
    {
        $dashboard = new Orchid;
        $class = $dashboard->modelClass('UnknownClass', User::class);

        $default = new User;

        $this->assertEquals($class, $default);
    }

    #[TestWith([User::class, 'MyCustomClass'])]
    #[TestWith(['auth.user', 'App\\Models\\MissingUser'])]
    public function testMissingConfiguredModelIsReturnedByName(string $key, string $missing): void
    {
        $dashboard = new Orchid;

        // @phpstan-ignore argument.type (This test registers a missing class.)
        $dashboard->useModel($key, $missing);

        $this->assertSame($missing, $dashboard->modelClass($key));
    }

    public function testRoleUsersUseTheConfiguredEloquentModel(): void
    {
        OrchidFacade::useModel(User::class, EmptyUserModel::class);

        $this->assertInstanceOf(EmptyUserModel::class, (new Role)->users()->getRelated());
    }

    public function testIsRegisterResource(): void
    {
        $dashboard = new Orchid;

        $script = $dashboard
            ->registerResource('scripts', 'app.js')
            ->getResource('scripts');

        $this->assertEquals([
            'app.js',
        ], $script);

        $stylesheets = $dashboard
            ->registerResource('stylesheets', 'style.css')
            ->getResource('stylesheets');

        $this->assertEquals([
            'style.css',
        ], $stylesheets);

        $this->assertEquals($dashboard->getResource(), collect([
            'scripts'     => [
                'app.js',
            ],
            'stylesheets' => [
                'style.css',
            ],
        ]));

        $rewriteScript = $dashboard
            ->registerResource('scripts', 'custom-app.js')
            ->getResource('scripts');

        $this->assertEquals([
            'app.js',
            'custom-app.js',
        ], $rewriteScript);

        $rewriteStyle = $dashboard
            ->registerResource('stylesheets', 'custom-style.css')
            ->getResource('stylesheets');

        $this->assertEquals([
            'style.css',
            'custom-style.css',
        ], $rewriteStyle);
    }

    /**
     * @param string $name
     */
    public function testIsMacro($name = 'customMarcoName'): void
    {
        OrchidFacade::macro('returnNameMacroFunction', fn (string $test) => $test);

        $this->assertEquals(OrchidFacade::returnNameMacroFunction($name), $name);
    }

    public function testRegisterMenuElement(): void
    {
        $dashboard = new Orchid;

        $view = $dashboard
            ->registerMenuElement(Menu::make('Item 1')->sort(3))
            ->registerMenuElement(Menu::make('Item 2')->sort(2))
            ->renderMenu();

        $this->assertStringContainsString('Item 2', $view);
        $this->assertStringContainsString('Item 1', $view);
        $this->assertTrue(Str::of($view)->after('Item 2')->contains('Item 1'));
    }

    public function testAddMenuSubElements(): void
    {
        $dashboard = new Orchid;

        $view = $dashboard
            ->registerMenuElement(Menu::make('Item 1')->slug('item'))
            ->addMenuSubElements('item', [
                Menu::make('Sub-element'),
            ])
            ->renderMenu();

        $this->assertStringContainsString('Sub-element', $view);
    }

    protected function setUp(): void
    {
        parent::setUp();
        OrchidFacade::flush();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        OrchidFacade::flush();
    }
}
