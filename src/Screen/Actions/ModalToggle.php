<?php

declare(strict_types=1);

namespace Orchid\Screen\Actions;

use Illuminate\Support\Arr;

/**
 * Class ModalToggle.
 *
 * @method ModalToggle name(string $name = null)
 * @method ModalToggle icon(string $icon = null)
 * @method ModalToggle class(string $classes = null)
 * @method ModalToggle modalTitle(string $title)
 * @method ModalToggle async(bool $enabled = true)
 * @method ModalToggle open(bool $status = true)
 */
class ModalToggle extends Button
{
    protected $view = 'orchid::actions.modal';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'class'      => 'btn btn-link icon-link gap-2',
        'modal'      => null,
        'method'     => null,
        'modalTitle' => null,
        'icon'       => null,
        'action'     => null,
        'async'      => false,
        'open'       => false,
        'parameters' => [],
    ];

    /**
     * @param int|string|array<array-key, mixed> $options
     */
    public function asyncParameters($options = []): self
    {
        return $this
            ->parameters(Arr::wrap($options))
            ->set('async', 'true');
    }

    /**
     * Target a modal and optionally pass arguments to its deferred loader.
     *
     * @param array<array-key, mixed> $options
     *
     * @return $this
     */
    public function modal(string $name, array $options = [])
    {
        $this->set('modal', $name);

        if (! empty($options)) {
            $this->asyncParameters($options);
        }

        return $this;
    }
}
