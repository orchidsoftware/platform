<?php

declare(strict_types=1);

namespace Orchid\Tests\Console;

use Generator;
use Illuminate\Support\Str;
use Orchid\Access\Permissions;
use Orchid\Platform\Models\User;
use Orchid\Support\Facades\Orchid;
use Orchid\Tests\TestConsoleCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ArtisanTest extends TestConsoleCase
{
    public static function artisanOrchidMake(): Generator
    {
        yield ['Chart', 'orchid:chart', 'Orchid/Layouts/'];
        yield ['Table', 'orchid:table', 'Orchid/Layouts/'];
        yield ['Rows', 'orchid:rows', 'Orchid/Layouts/'];
        yield ['Selection', 'orchid:selection', 'Orchid/Layouts/'];
        yield ['Listener', 'orchid:listener', 'Orchid/Layouts/'];
        yield ['TabMenu', 'orchid:tab-menu', 'Orchid/Layouts/'];
        yield ['SideMenu', 'orchid:side-menu', 'Orchid/Layouts/'];
        yield ['Presenter', 'orchid:presenter', 'Orchid/Presenters/'];
        yield ['Screen', 'orchid:screen', 'Orchid/Screens/'];
        yield ['Filter', 'orchid:filter', 'Orchid/Filters/'];
    }

    #[DataProvider('artisanOrchidMake')]
    public function testArtisanOrchidMake(string $name, string $command, string $path): void
    {
        $file = Str::random();

        $this->artisan($command, ['name' => $file])
            ->expectsOutputToContain($name)
            ->assertOk();

        $this->assertFileExists(app_path($path.$file.'.php'));
    }

    public function testArtisanOrchidAdmin(): void
    {
        $this->artisan('orchid:admin')
            ->expectsQuestion('What is your name?', 'testConsoleCreateUser')
            ->expectsQuestion('What is your email?', 'testConsoleCreateUser@console.loc')
            ->expectsQuestion('What is the password?', 'testConsoleCreateUser')
            ->expectsOutputToContain('User created successfully.')
            ->assertSuccessful();

        $this->artisan('orchid:admin')
            ->expectsQuestion('What is your name?', 'testConsoleCreateUser')
            ->expectsQuestion('What is your email?', 'testConsoleCreateUser@console.loc')
            ->expectsQuestion('What is the password?', 'testConsoleCreateUser')
            ->expectsOutputToContain('User exist')
            ->assertFailed();

        $user = User::factory()->create([
            'permissions' => [],
        ]);

        $this->assertInstanceOf(Permissions::class, $user->permissions);
        $this->assertSame([], $user->permissions->toArray());

        $this->artisan('orchid:admin', ['--id' => $user->id])
            ->expectsOutputToContain('User permissions updated.')
            ->assertSuccessful();

        $user->refresh();

        $this->assertSame(Orchid::allowedPermissions()->toArray(), $user->permissions?->toArray());
    }

    public function testAdminCommandFailsForMissingUser(): void
    {
        $this->artisan('orchid:admin', ['--id' => 1])->assertFailed();
    }

    public function testArtisanOrchidInstall(): void
    {
        $this->artisan('orchid:install')
            ->expectsOutputToContain("To start the embedded server, run 'artisan serve'")
            ->assertOk();
    }

    public function testArtisanOrchidLink(): void
    {
        $this->artisan('orchid:publish')
            ->assertOk();
    }
}
