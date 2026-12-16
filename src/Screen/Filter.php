<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Orchid\Filters\QueryFilter;
use Orchid\Screen\Contracts\Fieldable;

abstract class Filter extends QueryFilter
{
    /**
     * The value delimiter.
     *
     * @var string
     */
    protected static $delimiter = ',';

    /** @return array<string> */
    public function parameters(): array
    {
        return [];
    }

    public function shouldApply(): bool
    {
        $parameters = $this->parameters();

        return $parameters === [] || $this->matches(...$parameters);
    }

    /**
     * @return iterable<string, mixed>
     */
    public function query(): iterable
    {
        return $this->request->only($this->parameters());
    }

    /**
     * Get the display fields.
     *
     * @return iterable<Fieldable>
     */
    public function display(): iterable
    {
        return [];
    }

    /**
     * The displayable name of the filter.
     */
    public function name(): string
    {
        return class_basename(static::class);
    }

    public function render(): string
    {
        $fields = collect($this->display())
            ->map(fn (Fieldable $field) => $field->set('form', 'filters'));
        $params = $this->query();

        $builder = new Builder($fields, new Repository($params));

        return $builder->generateForm();
    }

    /**
     * Count fields in the filter.
     */
    public function count(): int
    {
        return collect($this->display())->count();
    }

    /**
     * Hide/show the filter in the selection
     */
    public function isDisplay(): bool
    {
        return ! empty($this->display());
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        $params = $this->request->only($this->parameters());
        $values = collect($params)->flatten()->implode(static::$delimiter);

        return $this->name().': '.$values;
    }

    /**
     * Link without filters applied
     */
    public function resetLink(): string
    {
        $params = http_build_query($this->request->except($this->parameters()));

        return url($this->request->url().'?'.$params);
    }
}
