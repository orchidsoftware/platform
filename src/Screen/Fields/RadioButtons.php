<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use BackedEnum;
use Orchid\Screen\Field;

/**
 * Class RadioButtons.
 *
 * @method $this accesskey($value = true)
 * @method $this autofocus($value = true)
 * @method $this disabled($value = true)
 * @method $this form($value = true)
 * @method $this name(string $value = null)
 * @method $this required(bool $value = true)
 * @method $this size($value = true)
 * @method $this tabindex($value = true)
 * @method $this help(string $value = null)
 * @method $this popover(string $value = null)
 * @method $this title(string $value = null)
 * @method $this options(array<array-key, string|int> $value = [])
 */
class RadioButtons extends Field
{
    protected $view = 'orchid::fields.radiobutton';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'type'  => 'radio',
        'class' => 'btn-check',
    ];

    /**
     * Attributes available for a particular tag.
     */
    protected $inlineAttributes = [
        'accesskey',
        'autofocus',
        'disabled',
        'form',
        'name',
        'required',
        'size',
        'tabindex',
        'type',
    ];

    /**
     * RadioButtons constructor.
     */
    public function __construct()
    {
        $this->declareActive();
    }

    /**
     * Mark the radio option active when its key matches the selected value.
     */
    public function declareActive(): static
    {
        return $this->set('active', static function (
            string $key,
            BackedEnum|string|null $value = null,
        ): bool {
            return $key === ($value instanceof BackedEnum ? (string) $value->value : $value);
        });
    }
}
