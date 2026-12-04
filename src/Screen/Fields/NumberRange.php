<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Illuminate\Support\Str;
use Orchid\Screen\Field;

/**
 * Class NumberRange.
 *
 * @method $this form($value = true)
 * @method $this name(string $value = null)
 * @method $this help(string $value = null)
 * @method $this popover(string $value = null)
 * @method $this title(string $value = null)
 */
class NumberRange extends Field
{
    protected $view = 'orchid::fields.numberRange';

    protected $attributes = [
        'class'    => 'form-control',
        'type'     => 'number',
    ];
    protected $inlineAttributes = [
        'form',
        'name',
        'class',
        'min',
        'max',
        'pattern',
        'readonly',
        'step',
        'type',
    ];

    /**
     * Keep the name-based default ID used by both range inputs.
     */
    public function generateId(): static
    {
        return filled($this->get('id'))
            ? $this
            : $this->set('id', Str::slug($this->get('name')));
    }
}
