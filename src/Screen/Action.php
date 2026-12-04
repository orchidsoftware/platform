<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Orchid\Screen\Contracts\Actionable;
use Orchid\Support\Color;

/**
 * @template TAttributes of array<string, mixed> = array<string, mixed>
 *
 * @extends Field<TAttributes>
 */
class Action extends Field implements Actionable
{
    /**
     * Override the form view.
     */
    protected $typeForm = 'orchid::partials.fields.clear';

    /**
     * Attributes copied to the action element so callers can control its behavior.
     */
    protected $inlineAttributes = [
        'type',
        'autofocus',
        'disabled',
        'tabindex',
    ];

    /**
     * Action attributes that are translated before rendering.
     */
    protected $translations = [
        'name',
    ];

    public function name(?string $name = null): self
    {
        return $this->set('name', $name ?? '');
    }

    /**
     * Set the button's visual style based on the given `Color` enum.
     *
     * This method applies a CSS class to the action element that corresponds to
     * the desired button color, ensuring consistency with the platform's color palette.
     *
     * @param Color $visual The color style to apply to the button.
     *
     * @return static
     */
    public function type(Color $visual): self
    {
        $colors = array_map(static fn (Color $color) => 'btn-'.$color->name(), Color::cases());

        $class = str_replace($colors, '', (string) $this->get('class'));

        $this->set('class', $class.' btn-'.$visual->name());

        return $this;
    }

    /**
     * @throws \Throwable
     *
     * @return Factory|View|mixed
     */
    public function build(?Repository $repository = null)
    {
        return $this->render();
    }

    /**
     * Enable or disable Hotwire Turbo for this action's click event.
     *
     * By setting the `turbo` attribute, this method controls whether
     * Hotwire Turbo should be applied when the action is clicked.
     *
     * @param bool $status Set to `true` to disable Turbo, or `false` to enable it (default).
     *
     * @return static
     */
    public function rawClick(bool $status = false): self
    {
        $this->set('turbo', $status);

        return $this;
    }

    /**
     * Adds the 'stretched-link' class to the element, making its parent block clickable.
     *
     * The `stretched` method appends the 'stretched-link' class to the element's 'class' attribute,
     * allowing the entire parent block of the element to become clickable.
     *
     * Notes: The parent block must have `position: relative`.
     *
     * @return $this
     */
    public function stretched(): self
    {
        $this->attributes['class'] .= ' stretched-link';

        return $this;
    }
}
