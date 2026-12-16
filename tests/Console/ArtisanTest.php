<?php

declare(strict_types=1);

namespace Orchid\Tests\Console;

use Generator;
use Illuminate\Console\Command;
use Illuminate\Foundation\Auth\User as LaravelUser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Orchid\Access\Permissions;
use Orchid\Platform\Events\InstallEvent;
use Orchid\Platform\Models\User;
use Orchid\Screen\Filter;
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

    public function testGeneratedFilterIsAScreenFilter(): void
    {
        $name = 'Filter'.Str::random();

        $this->artisan('orchid:filter', ['name' => $name])->assertOk();

        require app_path('Orchid/Filters/'.$name.'.php');

        $class = 'App\\Orchid\\Filters\\'.$name;

        $this->assertInstanceOf(Filter::class, new $class);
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

        $this->assertSame(Orchid::allowedPermissions()->toArray(), $user->permissions->toArray());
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

    public function testInstallationStopsWhenMigrationFails(): void
    {
        $model = $this->createApplicationUserModel();
        $contents = File::get($model);
        Event::fake([InstallEvent::class]);

        Artisan::registerCommand(new class extends Command
        {
            protected $signature = 'migrate';

            public function handle(): int
            {
                return 7;
            }
        });

        $storageLink = new class extends Command
        {
            protected $signature = 'storage:link';

            public bool $ran = false;

            public function handle(): int
            {
                $this->ran = true;

                return self::SUCCESS;
            }
        };
        Artisan::registerCommand($storageLink);

        $this->artisan('orchid:install')
            ->expectsOutputToContain('migrate')
            ->doesntExpectOutputToContain('Completed!')
            ->assertExitCode(7);

        $this->assertFalse($storageLink->ran);
        $this->assertSame($contents, File::get($model));
        Event::assertNotDispatched(InstallEvent::class);
    }

    public function testSuccessfulInstallationPreservesApplicationUserModel(): void
    {
        $model = $this->createApplicationUserModel();
        $contents = File::get($model);

        $this->artisan('orchid:install')->assertOk();

        $this->assertSame($contents, File::get($model));
    }

    public function testInstallationFailsWhenADirectoryBlocksTheStorageLink(): void
    {
        $disk = Storage::fake('orchid-install-blocked-link');
        $link = $disk->path('public/storage');
        $target = $disk->path('storage/app/public');
        File::ensureDirectoryExists($link);
        File::ensureDirectoryExists($target);
        config(['filesystems.links' => [$link => $target]]);
        Event::fake([InstallEvent::class]);

        $this->artisan('orchid:install')
            ->doesntExpectOutputToContain('Completed!')
            ->assertFailed();

        $this->assertDirectoryExists($link);
        $this->assertFalse(is_link($link));
        Event::assertNotDispatched(InstallEvent::class);
    }

    public function testInstallationAcceptsTheCorrectStorageLinkOnARetry(): void
    {
        $disk = Storage::fake('orchid-install-storage-link-'.Str::random(8));
        $link = $disk->path('public/storage');
        $target = $disk->path('storage/app/public');
        File::ensureDirectoryExists(dirname($link));
        File::ensureDirectoryExists($target);
        File::put($target.'/example.txt', 'Linked storage');
        config(['filesystems.links' => [$link => $target]]);

        $status = Artisan::call('orchid:install');
        $this->assertSame(0, $status, Artisan::output());
        $this->assertSame('Linked storage', File::get($link.'/example.txt'));

        if (! windows_os()) {
            config(['filesystems.links' => [$link => '../storage/app/public']]);
        }

        $this->artisan('orchid:install')->doesntExpectOutputToContain('link already exists')->assertOk();

        $this->assertSame('Linked storage', File::get($link.'/example.txt'));
    }

    public function testInstallationUsesTheOrchidUserInScreensForAnAccessOnlyGuardModel(): void
    {
        $this->createApplicationUserModel();
        config(['auth.providers.users.model' => InstallAccessUser::class]);

        $stub = 'Orchid/Screens/User/UserListScreen.php';
        File::ensureDirectoryExists(dirname(app_path($stub)));
        File::copy(Orchid::path('stubs/app/'.$stub), app_path($stub));

        $this->artisan('orchid:install')->assertOk();

        $this->assertStringContainsString('use '.User::class.';', File::get(app_path($stub)));
    }

    public function testInstallationUsesTheConfiguredUserInUnmodifiedStubs(): void
    {
        $this->createApplicationUserModel();
        config([
            'orchid.guard'                 => null,
            'auth.defaults.guard'          => 'web',
            'auth.guards.web.provider'     => 'users',
            'auth.providers.users.model'   => \App\Models\User::class,
        ]);

        $stub = 'Orchid/Screens/User/UserListScreen.php';
        $customStub = 'Orchid/Screens/User/UserEditScreen.php';
        $customContents = File::get(Orchid::path('stubs/app/'.$customStub))."\n// Application-specific screen.\n";

        File::ensureDirectoryExists(dirname(app_path($stub)));
        File::copy(Orchid::path('stubs/app/'.$stub), app_path($stub));
        File::put(app_path($customStub), $customContents);

        $this->artisan('orchid:install')->assertOk();

        $this->assertStringContainsString('use App\\Models\\User;', File::get(app_path($stub)));
        $this->assertSame($customContents, File::get(app_path($customStub)));
    }

    public static function unsupportedAuthenticationModels(): Generator
    {
        yield 'default Laravel model' => [LaravelUser::class];

        $model = new class extends LaravelUser
        {
            public function hasAccess(string $permission): bool
            {
                return true;
            }
        };

        yield 'model without hasAnyAccess' => [$model::class];
    }

    #[DataProvider('unsupportedAuthenticationModels')]
    public function testInstallationRequiresAnAuthenticationModelThatSupportsAccessChecks(string $model): void
    {
        config([
            'orchid.guard'               => 'web',
            'auth.guards.web.provider'   => 'users',
            'auth.providers.users.model' => $model,
        ]);
        Event::fake([InstallEvent::class]);

        $this->artisan('orchid:install')
            ->expectsOutputToContain('make your authentication model extend '.User::class)
            ->doesntExpectOutputToContain('Completed!')
            ->assertFailed();

        Event::assertNotDispatched(InstallEvent::class);
    }

    private function createApplicationUserModel(): string
    {
        $this->app->useAppPath(Storage::fake('orchid-install')->path('app'));
        $path = app_path('Models/User.php');

        File::ensureDirectoryExists(dirname($path));
        File::put($path, <<<'PHP'
            <?php

            namespace App\Models;

            class User extends \Illuminate\Foundation\Auth\User
            {
                public const CUSTOM_PROVIDER = 'app';
            }
            PHP);

        return $path;
    }

    public function testArtisanOrchidLink(): void
    {
        $this->artisan('orchid:publish')
            ->assertOk();
    }
}

class InstallAccessUser extends LaravelUser
{
    public function hasAccess(string $permission): bool
    {
        return true;
    }

    /**
     * @param iterable<string>|string|null $permissions
     */
    public function hasAnyAccess($permissions): bool
    {
        return true;
    }
}
