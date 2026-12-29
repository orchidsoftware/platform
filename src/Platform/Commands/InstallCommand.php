<?php

declare(strict_types=1);

namespace Orchid\Platform\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Orchid\Platform\Events\InstallEvent;
use Orchid\Platform\Models\User;
use Orchid\Platform\Providers\ConsoleServiceProvider;
use Orchid\Support\Facades\Orchid;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'orchid:install')]
class InstallCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'orchid:install';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install all of the Orchid files';

    /**
     * Publish and migrate the Orchid installation.
     */
    public function handle(): int
    {
        $model = $this->configuredUserModel();
        $userModel = null;

        if ($model !== null) {
            $userModel = class_exists($model) ? new ReflectionClass($model) : null;

            if (! $userModel instanceof ReflectionClass || ! $this->supportsOrchidAccess($userModel)) {
                $this->error(
                    'Before installing Orchid, make your authentication model extend '.User::class.'.'
                );
                $this->line('If your model overrides casts(), include parent::casts() in its return value.');

                return self::FAILURE;
            }
        }

        $this->comment('Installation started. Please wait...');
        $this->info('Version: '.Orchid::version());

        $status = $this->runInstallationSteps();

        if ($status !== self::SUCCESS) {
            return $status;
        }

        $this->configureUserStubs($this->screenUserModel($userModel));

        $this->info('Completed!');
        $this->comment("To create a user, run 'artisan orchid:admin'");
        $this->line("To start the embedded server, run 'artisan serve'");
        $this->line('Visit https://github.com/orchidsoftware/platform to support Orchid.');

        event(new InstallEvent($this));

        return self::SUCCESS;
    }

    private function runInstallationSteps(): int
    {
        $steps = [
            'vendor:publish' => [
                '--provider' => ConsoleServiceProvider::class,
                '--tag'      => [
                    'orchid-config',
                    'orchid-migrations',
                    'orchid-app-stubs',
                    'orchid-assets',
                ],
            ],
            'migrate' => [],
        ];

        foreach ($steps as $command => $parameters) {
            $status = $this->call($command, $parameters);

            if ($status !== self::SUCCESS) {
                $this->error("Orchid installation stopped because {$command} failed.");

                return $status;
            }
        }

        return $this->linkStorage();
    }

    private function configuredUserModel(): ?string
    {
        $guard = config('orchid.guard') ?: Auth::getDefaultDriver();
        $provider = config("auth.guards.{$guard}.provider");
        $model = config("auth.providers.{$provider}.model");

        return is_string($model) ? $model : null;
    }

    /**
     * @param ReflectionClass<object> $model
     */
    private function supportsOrchidAccess(ReflectionClass $model): bool
    {
        foreach (['hasAccess', 'hasAnyAccess'] as $ability) {
            if (! $model->hasMethod($ability)) {
                return false;
            }

            $method = $model->getMethod($ability);

            if (! $method->isPublic() || $method->isStatic()) {
                return false;
            }
        }

        return true;
    }

    private function linkStorage(): int
    {
        $links = config('filesystems.links') ?? [public_path('storage') => storage_path('app/public')];
        $pending = array_filter(
            $links,
            fn (string $target, string $link): bool => ! $this->storageLinkMatches($link, $target),
            ARRAY_FILTER_USE_BOTH
        );

        if ($pending === []) {
            return self::SUCCESS;
        }

        $status = $this->createStorageLinks($pending);

        if ($status !== self::SUCCESS) {
            $this->error('Orchid installation stopped because storage:link failed.');

            return $status;
        }

        foreach ($pending as $link => $target) {
            if (! $this->storageLinkMatches($link, $target)) {
                $this->error("Storage link [{$link}] must point to [{$target}].");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param array<string, string> $links
     */
    private function createStorageLinks(array $links): int
    {
        $original = config('filesystems.links');
        $paths = [];

        foreach ($links as $link => $target) {
            $paths[str_replace('/', DIRECTORY_SEPARATOR, $link)] = str_replace(
                '/',
                DIRECTORY_SEPARATOR,
                $target,
            );
        }

        config(['filesystems.links' => $paths]);

        try {
            return $this->call('storage:link');
        } finally {
            config(['filesystems.links' => $original]);
        }
    }

    private function storageLinkMatches(string $link, string $target): bool
    {
        if (is_link($link) && readlink($link) === $target) {
            return true;
        }

        if (! windows_os() && ! str_starts_with($target, '/')) {
            $target = dirname($link).'/'.$target;
        }

        return $this->sameFile($link, $target);
    }

    private function sameFile(string $left, string $right): bool
    {
        $left = realpath($left);
        $right = realpath($right);

        if ($left === false || $right === false) {
            return false;
        }

        $leftStat = stat($left);
        $rightStat = stat($right);

        return $leftStat !== false && $rightStat !== false
            && $leftStat['dev'] === $rightStat['dev'] && $leftStat['ino'] === $rightStat['ino'];
    }

    /**
     * @param ReflectionClass<object>|null $model
     */
    private function screenUserModel(?ReflectionClass $model): string
    {
        if (! $model instanceof ReflectionClass
            || $model->isAnonymous()
            || ! $model->isSubclassOf(User::class)) {
            return User::class;
        }

        return $model->getName();
    }

    private function configureUserStubs(string $model): void
    {
        $imports = ['use Orchid\\Platform\\Models\\User;', 'use App\\Models\\User;'];
        $alias = class_basename($model) === 'User' ? ';' : ' as User;';
        $import = 'use '.$model.$alias;

        foreach (File::allFiles(Orchid::path('stubs/app/Orchid')) as $stub) {
            $source = File::get($stub->getPathname());
            $contents = str_replace($imports, $import, $source);
            $path = app_path('Orchid/'.$stub->getRelativePathname());

            if ($contents !== $source
                && ! is_link($path)
                && File::isFile($path)
                && File::get($path) === $source) {
                File::replace($path, $contents, fileperms($path) & 0777);
            }
        }
    }
}
