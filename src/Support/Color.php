<?php

declare(strict_types=1);

namespace Orchid\Support;

/**
 * This class represents a list of colors.
 *
 * @method static self INFO()
 * @method static self SUCCESS()
 * @method static self WARNING()
 * @method static self BASIC()
 * @method static self DEFAULT()
 * @method static self DANGER()
 * @method static self PRIMARY()
 * @method static self SECONDARY()
 * @method static self LIGHT()
 * @method static self DARK()
 * @method static self LINK()
 * @method static self ERROR()
 */
enum Color
{
    // All available colors
    case INFO;
    case SUCCESS;
    case WARNING;
    case BASIC;
    case DEFAULT;
    case DANGER;
    case PRIMARY;
    case SECONDARY;
    case LIGHT;
    case DARK;
    case LINK;
    case ERROR;

    /**
     * This method returns the name of the given color.
     */
    public function name(): string
    {
        return match ($this) {
            Color::INFO                  => 'info',
            Color::SUCCESS               => 'success',
            Color::WARNING               => 'warning',
            Color::BASIC, Color::DEFAULT => 'default',
            Color::DANGER, Color::ERROR  => 'danger',
            Color::PRIMARY               => 'primary',
            Color::SECONDARY             => 'secondary',
            Color::LIGHT                 => 'light',
            Color::DARK                  => 'dark',
            Color::LINK                  => 'link',
        };
    }

    /**
     * This method returns the color based on the given name.
     * It is used to maintain backwards compatibility to 13.0.
     *
     * @param string                  $name
     * @param array<array-key, mixed> $arguments
     */
    public static function __callStatic($name, $arguments): self
    {
        return collect(Color::cases())
            ->filter(fn (Color $color): bool => $color->name === $name)
            ->first() ?? Color::BASIC;
    }
}
