<?php

namespace Orchid\Screen\Layouts;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Orchid\Screen\Builder;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Orchid;

abstract class Listener extends Layout
{
    protected $template = 'orchid::layouts.listener';

    /**
     * List of field names for which values will be listened.
     *
     * @var string[]
     */
    protected $targets = [];

    /**
     * Layouts to render initially and rebuild when a watched field changes.
     *
     * @return iterable<Layout|string>
     */
    abstract protected function layouts(): iterable;

    abstract public function handle(Repository $repository, Request $request): Repository;

    /**
     * @return mixed|void
     */
    public function build(Repository $repository)
    {
        if (! $this->isSee()) {
            return;
        }

        $this->query = $repository;
        $this->layouts = $this->layouts();

        $this->variables = array_merge($this->variables, [
            'targets'    => collect($this->targets)
                ->map(fn ($target): string => Builder::convertDotToArray($target))
                ->toJson(),
            'asyncRoute' => $this->asyncRoute(),
        ]);

        return $this->buildAsDeep($repository);
    }

    /**
     * Returns the system layer name.
     * Required to define an asynchronous layer.
     */
    public function getSlug(): string
    {
        return hash('xxh3', (static::class));
    }

    /**
     * Return URL for screen template requests from the browser.
     */
    protected function asyncRoute(): ?string
    {
        $screen = Orchid::getCurrentScreen();

        if (! $screen instanceof Screen) {
            return null;
        }

        return route('orchid.async.listener', [
            'screen' => Crypt::encryptString($screen::class),
            'layout' => Crypt::encryptString(static::class),
        ]);
    }
}
