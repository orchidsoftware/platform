<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Illuminate\Support\Arr;
use Orchid\Screen\Field;

/**
 * @method $this keyLabel(string $value = null)
 * @method $this valueLabel(string $value = null)
 * @method $this keyPlaceholder(string $value = null)
 * @method $this valuePlaceholder(string $value = null)
 * @method $this addRowLabel(string $value = null)
 * @method $this addable(bool $value = true)
 * @method $this deletable(bool $value = true)
 * @method $this editableKeys(bool $value = true)
 * @method $this editableValues(bool $value = true)
 * @method $this readonly(bool $value = true)
 * @method $this disabled(bool $value = true)
 */
class KeyValue extends Field
{
    /**
     * Blade view used to render the field.
     */
    protected $view = 'orchid::fields.keyValue';

    /**
     * Default attributes used to configure the field.
     */
    protected $attributes = [
        'value'            => [],
        'keyLabel'         => 'Key',
        'valueLabel'       => 'Value',
        'keyPlaceholder'   => '',
        'valuePlaceholder' => '',
        'addRowLabel'      => 'Add row',
        'disabled'         => false,
        'readonly'         => false,
        'addableRows'      => true,
        'removableRows'    => true,
        'reorderableRows'  => false,
        'editableKeys'     => true,
        'editableValues'   => true,
    ];

    /**
     * Enable or disable adding key-value rows.
     */
    public function addable(bool $value = true): static
    {
        return $this->set('addableRows', $value);
    }

    /**
     * Enable or disable removing key-value rows.
     */
    public function deletable(bool $value = true): static
    {
        return $this->set('removableRows', $value);
    }

    /**
     * Enable or disable reordering key-value rows.
     */
    public function reorderable(bool $value = true): static
    {
        return $this->set('reorderableRows', $value);
    }

    /**
     * Normalize bound values strictly and flashed request input for display.
     */
    protected function updateFieldValue(): static
    {
        $oldInput = request()->hasSession() ? request()->session()->getOldInput() : [];
        $name = $this->getOldName();

        if (Arr::has($oldInput, $name)) {
            return $this->set('value', $this->flashedRows(Arr::get($oldInput, $name)));
        }

        parent::updateFieldValue();

        return $this->set('value', $this->boundRows($this->get('value')));
    }

    /**
     * Keep valid cells visible when the previous submission failed validation.
     *
     * @return list<array{key: mixed, value: mixed}>
     */
    private function flashedRows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];
        foreach ($value as $key => $item) {
            $cells = is_array($item) ? $this->rowCells($item) : ['key' => $key, 'value' => $item];
            $rows[] = array_map(
                static fn ($cell): int|float|string|bool|null => $cell === null || is_scalar($cell)
                    ? $cell
                    : '',
                $cells,
            );
        }

        return $rows;
    }

    /**
     * Accept rows and associative maps supplied by the screen.
     *
     * @return list<array{key: mixed, value: mixed}>
     */
    private function boundRows(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (! is_array($value)) {
            throw new \InvalidArgumentException('KeyValue expects an array of rows or an associative array.');
        }

        $rows = [];

        foreach ($value as $key => $item) {
            $cells = is_int($key) && is_array($item) && array_key_exists('key', $item)
                ? $this->rowCells($item)
                : ['key' => $key, 'value' => $item];

            $rows[] = array_map($this->requireScalarCell(...), $cells);
        }

        return $rows;
    }

    /**
     * Keep explicit null values and supply a blank for missing values.
     *
     * @param array<array-key, mixed> $row
     *
     * @return array{key: mixed, value: mixed}
     */
    private function rowCells(array $row): array
    {
        return [
            'key'   => $row['key'] ?? null,
            'value' => array_key_exists('value', $row) ? $row['value'] : '',
        ];
    }

    private function requireScalarCell(mixed $cell): bool|int|float|string|null
    {
        if ($cell !== null && ! is_scalar($cell)) {
            throw new \InvalidArgumentException('KeyValue keys and values must be scalar or null.');
        }

        return $cell;
    }

    /**
     * Convert rows with nonempty keys into an associative array.
     *
     * @param array<array{key?: array-key|null, value?: mixed}> $rows
     *
     * @return array<array-key, mixed>
     */
    public static function rowsToArray(array $rows): array
    {
        return collect($rows)
            ->filter(fn (array $row): bool => filled($row['key'] ?? null))
            ->mapWithKeys(fn (array $row): array => [$row['key'] => $row['value'] ?? null])
            ->all();
    }
}
