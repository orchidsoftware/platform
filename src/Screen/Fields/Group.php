<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Illuminate\View\View;
use Orchid\Screen\Contracts\Fieldable;
use Orchid\Screen\Contracts\Groupable;
use Orchid\Screen\Field;

/**
 * @phpstan-consistent-constructor
 */
class Group implements \Stringable, Fieldable, Groupable
{
    /**
     * The group attribute containing its fields.
     */
    private const string FIELDS_ATTRIBUTE = 'group';

    /**
     * The group attribute containing the grid column widths.
     */
    private const string COLUMN_WIDTHS_ATTRIBUTE = 'widthColumns';

    /**
     * Default attributes value.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        self::FIELDS_ATTRIBUTE               => [],
        'class'                              => 'col-12 col-md form-group mb-md-0',
        'align'                              => 'align-items-baseline',
        'itemToEnd'                          => false,
        self::COLUMN_WIDTHS_ATTRIBUTE        => null,
    ];

    /**
     * Required Attributes.
     *
     * @var array<int, string>
     */
    protected $required = [];

    /**
     * @var view-string
     */
    protected $view = 'orchid::fields.group';

    /**
     * @param array<Fieldable> $group
     *
     * @return static
     */
    public static function make(array $group = [])
    {
        return (new static)->setGroup($group);
    }

    /**
     * @return Field[]
     */
    public function getGroup(): array
    {
        return $this->get(self::FIELDS_ATTRIBUTE, []);
    }

    /**
     * @return $this
     */
    public function setGroup(array $group = []): Groupable
    {
        return $this->set(self::FIELDS_ATTRIBUTE, $group);
    }

    /**
     * @return View
     */
    public function render(): ?View
    {
        if (empty($this->getGroup())) {
            return null;
        }

        return view($this->view, $this->attributes);
    }

    /**
     * Set the columns to automatically size based on their content.
     *
     * This method configures the columns to only take up as much width
     * as needed for their content. It achieves this by using the `max-content`
     * value in a CSS grid template, allowing each column to adjust dynamically
     * according to the size of its content.
     *
     * The number of columns is determined by counting the elements in the group,
     * and a repeat function is used to apply `max-content` for each column.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function autoWidth(): static
    {
        $countColumns = count($this->get(self::FIELDS_ATTRIBUTE));

        return $this->set(self::COLUMN_WIDTHS_ATTRIBUTE, sprintf('repeat(%s, max-content)', $countColumns));
    }

    /**
     * Set the columns to occupy the entire width of the screen.
     *
     * This method configures the columns to use the full available width,
     * effectively making them span across the entire width of the container.
     * By setting the width columns to null, it allows for a responsive layout
     * that adjusts based on screen size.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function fullWidth(): static
    {
        return $this->set(self::COLUMN_WIDTHS_ATTRIBUTE, null);
    }

    /**
     * Set the width of the columns using a CSS grid template.
     *
     * This method lets you define the column widths in a flexible way
     * by specifying a CSS grid template string. The template can include
     * various units such as percentages, pixels, or fractional units (fr).
     *
     * Example usage:
     * ```
     * // Define two columns with a 2:1 ratio
     * $group->widthColumns('8fr 4fr');
     *
     * // Set columns to specific pixel widths
     * $group->widthColumns('120px 300px');
     *
     * // Define columns with percentage widths
     * $group->widthColumns('30% 70%');
     *
     * // Use maximum content width for each column
     * $group->widthColumns('max-content max-content');
     *
     * // Create three equal columns
     * $group->widthColumns('1fr 1fr 1fr');
     *
     * // Use repeat to create four equal columns
     * $group->widthColumns('repeat(4, 1fr)');
     * ```
     *
     * @param string $template A string representing the CSS grid template
     *                         for the column widths. This should conform
     *                         to the CSS `grid-template-columns` specification.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function widthColumns(string $template): static
    {
        return $this->set(self::COLUMN_WIDTHS_ATTRIBUTE, $template);
    }

    /**
     * @param mixed $value
     */
    public function set(string $key, $value = true): static
    {
        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * @param mixed|null $value
     *
     * @return static|mixed|null
     */
    public function get(string $key, $value = null)
    {
        return $this->attributes[$key] ?? $value;
    }

    /**
     * Return the attributes configured for rendering.
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function form(string $name): static
    {
        $group = array_map(fn ($field) => $field->form($name), $this->getGroup());

        return $this->setGroup($group);
    }

    /**
     * Align columns along their baseline.
     *
     * This method sets the vertical alignment of the columns to the baseline,
     * ensuring that the text aligns according to the baseline of the content.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function alignBaseLine(): static
    {
        return $this->set('align', 'align-items-baseline');
    }

    /**
     * Center align columns vertically.
     *
     * This method sets the vertical alignment of the columns to the center,
     * ensuring that all columns are aligned in the middle of the container.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function alignCenter(): static
    {
        return $this->set('align', 'align-items-center');
    }

    /**
     * Align columns to the end of the container.
     *
     * This method sets the vertical alignment of the columns to the end,
     * positioning all columns at the bottom of the container.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function alignEnd(): static
    {
        return $this->set('align', 'align-items-end');
    }

    /**
     * Align columns to the start of the container.
     *
     * This method sets the vertical alignment of the columns to the start,
     * positioning all columns at the top of the container.
     *
     * @return static Returns the current instance for method chaining.
     */
    public function alignStart(): static
    {
        return $this->set('align', 'align-items-start');
    }

    /**
     * Render the component as a string.
     */
    public function __toString(): string
    {
        return (string) $this->render();
    }

    public function toEnd(): static
    {
        return $this->set('itemToEnd', true);
    }
}
