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

            if ($userModel === null || ! $this->supportsOrchidAccess($userModel)) {
                $this->error('Before installing Orchid, make your authentication model extend '.User::class.'.');
                $this->line('If your model overrides casts(), include parent::casts() in its return value.');

                return self::FAILURE;
            }
        }

        $this->comment('Installation started. Please wait...');
        $this->info('Version: '.Orchid::version());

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
            'migrate'      => [],
            'storage:link' => [],
        ];

        foreach ($steps as $command => $parameters) {
            $status = $this->call($command, $parameters);

            if ($status !== self::SUCCESS) {
                $this->error("Orchid installation stopped because {$command} failed.");

                return $status;
            }
        }

        if ($userModel !== null) {
            $this->configureUserStubs($userModel);
        }

        $this->info('Completed!');
        $this->comment("To create a user, run 'artisan orchid:admin'");
        $this->line("To start the embedded server, run 'artisan serve'");
        $this->line('Visit https://github.com/orchidsoftware/platform to support Orchid.');

        event(new InstallEvent($this));

        return self::SUCCESS;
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

    /**
     * @param ReflectionClass<object> $model
     */
    private function configureUserStubs(ReflectionClass $model): void
    {
        if ($model->isAnonymous()) {
            return;
        }

        $imports = ['use Orchid\\Platform\\Models\\User;', 'use App\\Models\\User;'];
        $alias = $model->getShortName() === 'User' ? ';' : ' as User;';
        $import = 'use '.$model->getName().$alias;

        foreach (File::allFiles(Orchid::path('stubs/app/Orchid')) as $stub) {
            $source = File::get($stub->getPathname());
            $contents = str_replace($imports, $import, $source);
            $path = app_path('Orchid/'.$stub->getRelativePathname());

            if ($contents !== $source && ! is_link($path) && File::isFile($path) && File::get($path) === $source) {
                File::replace($path, $contents, fileperms($path) & 0777);
            }
        }
    }
}
