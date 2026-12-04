<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Orchid\Screen\Concerns\Multipliable;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Support\ChoicePayload;

/**
 * Unified select field.
 *
 * Options can be loaded:
 * - Eagerly: fromModel(), fromQuery(), fromEnum(), or options()
 * - Lazily via HTTP: fromModel()->lazy($chunk) — loads in chunks when the user focuses or searches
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
 * @method $this options($value = null)
 * @method $this title(string $value = null)
 * @method $this maximumSelectionLength(int $value = 0)
 *
 * @extends Field<array{value?: array<mixed>|scalar|object|null, ...<string, mixed>}>
 */
class Select extends Field
{
    /**
     * The field attribute that enables an empty option.
     */
    private const string ALLOW_EMPTY_ATTRIBUTE = 'allowEmpty';

    /**
     * The field attribute indicating that options are loaded on demand.
     */
    private const string LAZY_ATTRIBUTE = 'isLazy';

    /**
     * The field attribute containing the lazy option page size.
     */
    private const string LAZY_CHUNK_ATTRIBUTE = 'lazyChunk';

    /**
     * The field attribute containing the available choices.
     */
    private const string OPTIONS_ATTRIBUTE = 'options';

    /**
     * The field attribute containing the source model class.
     */
    private const string RELATION_MODEL_ATTRIBUTE = 'relationModel';

    use Multipliable;

    /**
     * Default chunk size for lazy loading (options per request).
     */
    public const DEFAULT_LAZY_CHUNK = 10;

    /**
     * View template show.
     */
    protected $view = 'orchid::fields.select';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'class'                                => 'form-control',
        self::OPTIONS_ATTRIBUTE                => [],
        self::ALLOW_EMPTY_ATTRIBUTE            => false,
        'allowCreate'                          => false,
        'isOptionList'                         => false,
        self::LAZY_CHUNK_ATTRIBUTE             => null,
        self::RELATION_MODEL_ATTRIBUTE         => null,
        'relationName'                         => null,
        'relationKey'                          => null,
        'relationScope'                        => null,
        'relationAppend'                       => null,
        'relationSearchColumns'                => null,
        'relationHandler'                      => false,
        'choices'                              => null,
        self::LAZY_ATTRIBUTE                   => false,
        'selectedValues'                       => [],
        'allowEmptyValue'                      => 'false',
        'allowCreateValue'                     => 'false',
    ];

    /**
     * Attributes available for a particular tag.
     *
     * @var array<int, string>
     */
    protected $inlineAttributes = [
        'accesskey',
        'autofocus',
        'disabled',
        'form',
        'name',
        'required',
        'placeholder',
        'size',
        'tabindex',
        'tags',
        'maximumSelectionLength',
        'data-maximum-selection-length',
    ];

    /**
     * Create a new select field instance.
     */
    public function __construct()
    {
        $this->addBeforeRender(fn () => $this->prepareForRender());
    }

    /**
     * Load options in chunks via HTTP. Only applies when used with fromModel().
     * Ignored with fromQuery(), fromEnum(), or options() — those load eagerly.
     */
    public function lazy(int $chunk = self::DEFAULT_LAZY_CHUNK): static
    {
        return $this->set(self::LAZY_CHUNK_ATTRIBUTE, $chunk);
    }

    /**
     * Populate options from an Eloquent model (or class name).
     * Use with lazy() to load options via HTTP in chunks.
     *
     * @param class-string<Model>|Model $model
     */
    public function fromModel(string|Model $model, string $name, ?string $key = null): static
    {
        $instance = $model instanceof Model ? $model : new $model;
        $modelClass = $instance::class;
        $key ??= $instance->getKeyName();

        $this->setRelationParams($modelClass, $name, $key);

        if ($this->isLazy()) {
            return $this;
        }

        return $this->setFromEloquent($instance, $name, $key);
    }

    /**
     * Apply a scope when loading lazy options (e.g. filter by tenant).
     */
    public function applyScope(string $scope, mixed ...$parameters): static
    {
        return $this->set('relationScope', [
            'name'       => lcfirst($scope),
            'parameters' => $parameters,
        ]);
    }

    /**
     * Columns to search when loading lazy options.
     *
     * @param string|array<string> $columns
     */
    public function searchColumns(string|array ...$columns): static
    {
        return $this->set('relationSearchColumns', Arr::flatten($columns));
    }

    /**
     * Use another attribute for the option label in lazy mode.
     */
    public function displayAppend(string $append): static
    {
        return $this->set('relationAppend', $append);
    }

    /**
     * Maximum number of items that can be selected.
     */
    public function max(int $number): static
    {
        return $this->set('data-maximum-selection-length', (string) $number);
    }

    /**
     * Allow no selection (empty value).
     */
    public function allowEmpty(bool $value = true): static
    {
        return $this->set(self::ALLOW_EMPTY_ATTRIBUTE, $value);
    }

    /**
     * Allow creating options that are not present in the loaded list.
     */
    public function allowCreate(bool $value = true): static
    {
        return $this->set('allowCreate', $value);
    }

    /**
     * Allow creating options that are not present in the loaded list.
     *
     * @deprecated Use allowCreate() instead.
     */
    public function allowAdd(bool $value = true): static
    {
        return $this->allowCreate($value);
    }

    /**
     * Populate options from a PHP enum.
     *
     * @param class-string<\UnitEnum> $enum
     */
    public function fromEnum(string $enum, ?string $displayName = null): static
    {
        $options = [];
        foreach ($enum::cases() as $case) {
            $optionKey = $this->enumValue($case);
            $options[$optionKey] = $displayName === null ? __($case->name) : $case->$displayName();
        }
        $this->set(self::OPTIONS_ATTRIBUTE, $options);

        return $this->addBeforeRender(function () use ($enum): void {
            $value = collect($this->get('value'))
                ->map(fn ($item) => $item instanceof $enum ? $this->enumValue($item) : $item)
                ->all();

            $this
                ->set('value', $value)
                ->refreshSelectedValues();
        });
    }

    /**
     * Populate options from an Eloquent query.
     *
     * @param Builder<covariant Model> $builder
     */
    public function fromQuery(Builder $builder, string $name, ?string $key = null): static
    {
        $key ??= $builder->getModel()->getKeyName();

        return $this->setFromEloquent($builder->get(), $name, $key);
    }

    /**
     * Prepend an empty option to the list.
     *
     * @param string $name Label for the empty option
     * @param string $key  Value for the empty option
     */
    public function empty(string $name = '', string $key = ''): static
    {
        return $this->addBeforeRender(function () use ($name, $key): void {
            $options = $this->get(self::OPTIONS_ATTRIBUTE, []);

            $options = is_array($options)
                ? $options
                : $options->toArray();

            $this
                ->set(self::OPTIONS_ATTRIBUTE, [$key => $name] + $options)
                ->set(self::ALLOW_EMPTY_ATTRIBUTE, true)
                ->set('allowEmptyValue', 'true');
        });
    }

    /**
     * Allow selecting multiple options.
     *
     * @deprecated
     */
    public function taggable(): static
    {
        return $this->set('tags', true);
    }

    /**
     * Whether the field is in lazy (HTTP) mode.
     */
    protected function isLazy(): bool
    {
        return $this->get(self::LAZY_CHUNK_ATTRIBUTE) !== null;
    }

    /**
     * Prepare the values consumed by the select Blade view.
     */
    protected function prepareForRender(): void
    {
        $this
            ->set(self::LAZY_ATTRIBUTE, $this->hasLazyChoices())
            ->set('allowEmptyValue', var_export($this->get(self::ALLOW_EMPTY_ATTRIBUTE), true))
            ->set('allowCreateValue', var_export($this->get('allowCreate'), true));

        $this->refreshSelectedValues();

        if ($this->get(self::LAZY_ATTRIBUTE)) {
            if (! $this->get('relationHandler')) {
                $this->set('value', $this->choicePayload()->selectedOptions($this->get('value')));
            }

            $this->refreshChoices();

            return;
        }

        $this->set('isOptionList', array_is_list((array) $this->get(self::OPTIONS_ATTRIBUTE, [])));
    }

    /**
     * Determine whether the field has enough information for lazy choices.
     */
    protected function hasLazyChoices(): bool
    {
        return $this->isLazy() && ! empty($this->get(self::RELATION_MODEL_ATTRIBUTE));
    }

    /**
     * Store relation params so lazy() works whether called before or after fromModel().
     */
    protected function setRelationParams(string $modelClass, string $name, string $key): static
    {
        return $this
            ->set(self::RELATION_MODEL_ATTRIBUTE, $modelClass)
            ->set('relationName', $name)
            ->set('relationKey', $key);
    }

    /**
     * Return the relation append attribute name, or null.
     */
    protected function resolveRelationAppend(): ?string
    {
        $append = $this->get('relationAppend');

        return is_string($append) && $append !== '' ? $append : null;
    }

    /**
     * Build the encrypted choices payload exposed to JavaScript.
     *
     * Relation settings are kept as plain PHP values while the field is being
     * configured, then converted into a single encrypted payload before render.
     * That keeps the browser contract compact without encrypting every
     * intermediate field attribute separately.
     */
    protected function refreshChoices(): void
    {
        $this->set('choices', (string) $this->choicePayload());
    }

    /**
     * Build the choices payload from the configured relation settings.
     */
    protected function choicePayload(): ChoicePayload
    {
        $model = $this->get(self::RELATION_MODEL_ATTRIBUTE);
        $name = $this->get('relationName');
        $key = $this->get('relationKey');

        if (! is_string($model) || ! is_string($name) || ! is_string($key)) {
            throw new \UnexpectedValueException('Choice payload attributes must not be empty.');
        }

        return new ChoicePayload(
            model: $model,
            name: $name,
            key: $key,
            chunk: (int) $this->get(self::LAZY_CHUNK_ATTRIBUTE, self::DEFAULT_LAZY_CHUNK),
            scope: $this->get('relationScope'),
            append: $this->resolveRelationAppend(),
            searchColumns: $this->get('relationSearchColumns', []),
        );
    }

    /**
     * Populate options from resolved Eloquent models.
     *
     * @param Model|Collection<*, covariant Model> $source
     */
    private function setFromEloquent(Model|Collection $source, string $name, string $key): static
    {
        $this->set(self::OPTIONS_ATTRIBUTE, $source->pluck($name, $key));

        return $this->addBeforeRender(function () use ($key): void {
            if ($this->get(self::LAZY_ATTRIBUTE)) {
                return;
            }

            $this
                ->set('value', $this->normalizeSelectedValues($this->get('value'), $key))
                ->refreshSelectedValues();
        });
    }

    /**
     * Refresh the normalized selected values exposed to the Blade view.
     */
    private function refreshSelectedValues(): static
    {
        return $this->set('selectedValues', $this->get(self::LAZY_ATTRIBUTE) ? [] : $this->selectedValues());
    }

    /**
     * Values selected in eager mode, normalized for strict Blade checks.
     *
     * @return array<int, string>
     */
    private function selectedValues(): array
    {
        $value = $this->get('value', []);
        $items = is_array($value) && ! array_is_list($value)
            ? array_keys($value)
            : Arr::wrap($value);

        return collect($items)
            ->map(fn ($item): string => (string) $this->enumValue($item))
            ->all();
    }

    /**
     * Convert selected model/array/scalar values into the option keys expected by the select view.
     *
     * @return array<int, mixed>
     */
    private function normalizeSelectedValues(mixed $value, string $key): array
    {
        $items = $value instanceof Collection ? $value : collect(Arr::wrap($value));

        return $items
            ->map(fn ($item) => $this->normalizeSelectedValue($item, $key))
            ->filter(static fn ($item): bool => $item !== null)
            ->values()
            ->all();
    }

    /**
     * Normalize one selected model, array, scalar, or enum value.
     */
    private function normalizeSelectedValue(mixed $item, string $key): mixed
    {
        $value = is_object($item) || is_array($item)
            ? data_get($item, $key)
            : $item;

        return $this->enumValue($value);
    }

    /**
     * Convert enum values into their scalar representation.
     */
    private function enumValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum   => $value->name,
            default                       => $value,
        };
    }
}
