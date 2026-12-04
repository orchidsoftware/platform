<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Closure;
use Orchid\Screen\Field;

/**
 * Class Matrix.
 *
 * @method $this columns(array<array-key, string> $columns)
 * @method $this keyValue(bool $keyValue)
 * @method $this title(string $value = null)
 * @method $this help(string $value = null)
 *
 * @extends Field<array{
 *     value?: iterable<array-key, mixed>
 *         | (Closure(array<string, mixed>): (iterable<array-key, mixed>|null))
 *         | null,
 *     ...<string, mixed>
 * }>
 */
class Matrix extends Field
{
    protected $view = 'orchid::fields.matrix';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'index'             => 0,
        'removableRows'     => true,
        'idPrefix'          => null,
        'maxRows'           => 0,
        'keyValue'          => false,
        'fields'            => [],
        'addRowLabel'       => 'Add row',
        'columns'           => [
            'key',
            'value',
        ],
    ];

    /**
     * Matrix constructor.
     */
    public function __construct()
    {
        $this
            ->addBeforeRender(function () {
                $value = collect($this->get('value', []))
                    ->sortKeys()
                    ->toArray();
                $numericKeys = array_filter(array_keys($value), is_int(...));

                $this->set('value', $value);
                $this->set('index', max([0, ...$numericKeys]));
            })
            ->addBeforeRender(function () {
                $fields = $this->get('fields');

                foreach ($this->get('columns') as $key => $column) {
                    $fields[$key] ??= TextArea::make();

                    $fields[$column] ??= TextArea::make();
                }

                $this->set('fields', $fields);
            })
            ->addBeforeRender(function () {
                $idPrefix = $this->getIdPrefix();

                $this->set('idPrefix', $idPrefix);
            });
    }

    public function maxRows(int $count): static
    {
        return $this->set('maxRows', $count);
    }

    public function removableRows(bool $value = true): static
    {
        return $this->set('removableRows', $value);
    }

    /**
     * Key the editors by the column values passed to columns().
     *
     * @param Field[] $fields
     */
    public function fields(array $fields = []): static
    {
        return $this->set('fields', $fields);
    }

    public function addRowLabel(string $label): static
    {
        return $this->set('addRowLabel', $label);
    }

    /**
     * Return the configured row ID prefix or derive one from the field name.
     */
    protected function getIdPrefix(): string
    {
        $idPrefix = $this->get('idPrefix');

        if ($idPrefix !== null) {
            return (string) $idPrefix;
        }

        $slug = str_replace('.', '-', $this->getOldName());

        return "matrix-field-$slug";
    }
}
