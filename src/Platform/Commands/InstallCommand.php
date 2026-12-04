<?php

declare(strict_types=1);

namespace Orchid\Platform\Commands;

use Illuminate\Console\Command;
use Orchid\Platform\Events\InstallEvent;
use Orchid\Platform\Models\User;
use Orchid\Platform\Providers\ConsoleServiceProvider;
use Orchid\Support\Facades\Orchid;
use ReflectionMethod;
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
        $guard = config('orchid.guard', 'web');
        $provider = config("auth.guards.{$guard}.provider");
        $model = config("auth.providers.{$provider}.model");

        if (is_string($model) && (! method_exists($model, 'hasAccess')
            || ! (new ReflectionMethod($model, 'hasAccess'))->isPublic())) {
            $this->error('Before installing Orchid, make your authentication model extend '.User::class.'.');
            $this->line('If your model overrides casts(), include parent::casts() in its return value.');

            return self::FAILURE;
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

        $this->info('Completed!');
        $this->comment("To create a user, run 'artisan orchid:admin'");
        $this->line("To start the embedded server, run 'artisan serve'");
        $this->line('Visit https://github.com/orchidsoftware/platform to support Orchid.');

        event(new InstallEvent($this));

        return self::SUCCESS;
    }
}
