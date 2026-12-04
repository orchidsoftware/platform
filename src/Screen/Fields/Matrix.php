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
    /**
     * The matrix attribute containing the column fields.
     */
    private const string FIELDS_ATTRIBUTE = 'fields';

    protected $view = 'orchid::fields.matrix';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'index'                           => 0,
        'removableRows'                   => true,
        'idPrefix'                        => null,
        'maxRows'                         => 0,
        'keyValue'                        => false,
        self::FIELDS_ATTRIBUTE            => [],
        'addRowLabel'                     => 'Add row',
        'columns'                         => [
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

                $this->set('value', $value);
                $this->set('index',
                    empty($value) ? 0 : array_key_last($value)
                );
            })
            ->addBeforeRender(function () {
                $fields = $this->get(self::FIELDS_ATTRIBUTE);

                foreach ($this->get('columns') as $key => $column) {
                    $fields[$key] ??= TextArea::make();

                    $fields[$column] ??= TextArea::make();
                }

                $this->set(self::FIELDS_ATTRIBUTE, $fields);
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
        return $this->set(self::FIELDS_ATTRIBUTE, $fields);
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
