<?php

namespace Orchid\Platform\Configuration;

use Illuminate\Support\Facades\App;
use Orchid\Screen\Screen;
use Orchid\Support\Attributes\FlushOctaneState;

trait ManagesScreens
{
    /**
     * The current screen instance.
     */
    #[FlushOctaneState]
    private ?Screen $currentScreen = null;

    /**
     * Whether the current request loads only part of the page, such as a modal or a section of content.
     *
     * @var bool Set to true if the current request is a partial request, false otherwise.
     */
    #[FlushOctaneState]
    private bool $partialRequest = false;

    /**
     * Get the current screen instance.
     *
     * @return Screen|null The current screen instance or null if not set.
     */
    public function getCurrentScreen(): ?Screen
    {
        return $this->currentScreen;
    }

    /**
     * Get the current screen instance.
     *
     * @return static The current instance to allow method chaining.
     */
    public function setCurrentScreen(Screen $screen, bool $partialRequest = false): static
    {
        $this->currentScreen = $screen;
        $this->partialRequest = $partialRequest;

        App::singleton($screen::class, static fn (): Screen => $screen);
        App::rebinding($screen::class, static fn () => app($screen::class));

        return $this;
    }

    /**
     * Determine whether the request loads only part of the page, such as a modal or content section.
     *
     * @return bool True if the current request is a partial request, false otherwise.
     */
    public function isPartialRequest(): bool
    {
        return $this->partialRequest;
    }
}
