<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Orchid\Screen\Concerns\ComplexFieldConcern;
use Orchid\Screen\Fields\DateRange;
use Orchid\Screen\Fields\DateTimer;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\NumberRange;
use Orchid\Screen\Fields\Select;

class TD extends Cell
{
    /**
     * Align the cell to the left.
     */
    public const ALIGN_LEFT = 'start';
    /**
     * Align the cell to the center.
     */
    public const ALIGN_CENTER = 'center';
    /**
     * Align the cell to the right.
     */
    public const ALIGN_RIGHT = 'end';

    /**
     * Default when filter() is called without a type.
     */
    public const FILTER_TEXT = 'text';

    /**
     * Number input for a single value.
     */
    public const FILTER_NUMERIC = 'number';

    /**
     * Single date in Y-m-d format.
     */
    public const FILTER_DATE = 'date';

    /**
     * Date range with start and end keys.
     */
    public const FILTER_DATE_RANGE = 'dateRange';

    /**
     * Numeric range with min and max keys.
     */
    public const FILTER_NUMBER_RANGE = 'numberRange';

    /**
     * Multi-select populated by filterOptions().
     */
    public const FILTER_SELECT = 'select';
    /**
     * @var string|int|float|null
     */
    protected $width;
    /**
     * @var string|null
     */
    protected $style;
    /**
     * @var string|null
     */
    protected $class;
    /**
     * Field instance, input type, or built-in filter name.
     *
     * @var Field|string|null
     */
    protected $filter;
    /**
     * @var bool
     */
    protected $sort;
    /**
     * @var string
     */
    protected $align = self::ALIGN_LEFT;
    /**
     * @var int
     */
    protected $colspan = 1;
    /**
     * Displays whether the user can hide
     * or show the column in the browser.
     *
     * @var bool
     */
    protected $allowUserHidden = true;
    /**
     * Should the user independently enable
     * the display of the column.
     *
     * @var bool
     */
    protected $defaultHidden = false;
    /**
     * Possible options for filters if it's select
     *
     * @var iterable<array-key, string|int>
     */
    protected $filterOptions = [];

    /**
     * Memoize filter options for a single heading render.
     *
     * @var (Closure(): array<array-key, string|int>)|null
     */
    private ?Closure $resolveHeadingFilterOptions = null;

    /**
     * Callable return filter value in column
     *
     * @var callable
     */
    protected $callbackFilterValue;

    /**
     * Interpret numbers as pixels. Strings can include another unit.
     *
     * @param string|int|float $width
     */
    public function width($width): self
    {
        $this->width = $width;

        return $this;
    }

    /**
     * @param string $style
     */
    public function style($style): self
    {
        $this->style = $style;

        return $this;
    }

    /**
     * @param string $class
     */
    public function class($class): self
    {
        $this->class = $class;

        return $this;
    }

    /**
     * @param iterable<array-key, string|int> $filterOptions
     */
    public function filterOptions(iterable $filterOptions): self
    {
        $this->filterOptions = $filterOptions;

        return $this;
    }

    public function filterValue(callable $callable): self
    {
        $this->callbackFilterValue = $callable;

        return $this;
    }

    /**
     * @param Field|string|null                             $filter
     * @param iterable<array-key, string|int>|callable|null $options
     */
    public function filter($filter = self::FILTER_TEXT, $options = null): self
    {
        if (is_iterable($options)) {
            $this->filterOptions($options);
        }

        if (is_callable($options)) {
            $this->callbackFilterValue = $options;
        }

        $this->filter = $filter;

        return $this;
    }

    public function sort(bool $sort = true): self
    {
        $this->sort = $sort;

        return $this;
    }

    /**
     * @return $this
     */
    public function align(string $align): self
    {
        $this->align = $align;

        return $this;
    }

    /**
     * @return $this
     */
    public function alignLeft(): self
    {
        $this->align = self::ALIGN_LEFT;

        return $this;
    }

    /**
     * @return $this
     */
    public function alignRight(): self
    {
        $this->align = self::ALIGN_RIGHT;

        return $this;
    }

    /**
     * @return $this
     */
    public function alignCenter(): self
    {
        $this->align = self::ALIGN_CENTER;

        return $this;
    }

    /**
     * @return $this
     */
    public function colspan(int $colspan): self
    {
        $this->colspan = $colspan;

        return $this;
    }

    /**
     * Builds a column heading.
     *
     * @return View
     */
    public function buildTh()
    {
        $previousResolver = $this->resolveHeadingFilterOptions;
        $this->resolveHeadingFilterOptions = function (): array {
            static $options = null;

            return $options ??= $this->materializeFilterOptions();
        };

        try {
            return view('orchid::partials.layouts.th', [
                'width'        => is_numeric($this->width) ? $this->width.'px' : $this->width,
                'align'        => $this->align,
                'sort'         => $this->sort,
                'sortUrl'      => $this->buildSortUrl(),
                'column'       => $this->column,
                'title'        => $this->title,
                'filter'       => $this->buildFilter(),
                'filterString' => $this->buildFilterString(),
                'slug'         => $this->sluggable(),
                'popover'      => $this->popover,
            ]);
        } finally {
            $this->resolveHeadingFilterOptions = $previousResolver;
        }
    }

    protected function buildFilter(): ?Field
    {
        $filter = $this->filter;

        if ($filter === null) {
            return null;
        }

        if (is_string($filter)) {
            $filter = $this->detectConstantFilter($filter);
        }

        return $filter->name("filter[$this->column]")
            ->placeholder(__('Filter'))
            ->form('filters')
            ->value(get_filter($this->column))
            ->autofocus();
    }

    protected function detectConstantFilter(string $filter): Field
    {
        return match ($filter) {
            self::FILTER_DATE_RANGE   => DateRange::make()->disableMobile(),
            self::FILTER_NUMBER_RANGE => NumberRange::make(),
            self::FILTER_SELECT       => Select::make()
                ->options($this->getFilterOptions())
                ->multiple(),
            self::FILTER_DATE         => DateTimer::make()->inline()->format('Y-m-d'),
            default                   => Input::make()->type($filter),
        };
    }

    /**
     * Builds content for the column.
     *
     * @param Repository|Model $repository
     *
     * @return View
     */
    public function buildTd($repository, ?object $loop = null)
    {
        $value = $this->render
            ? $this->handler($repository, $loop)
            : $this->getContent($repository);

        return view('orchid::partials.layouts.td', [
            'align'   => $this->align,
            'value'   => $value,
            'render'  => $this->render,
            'slug'    => $this->sluggable(),
            'width'   => is_numeric($this->width) ? $this->width.'px' : $this->width,
            'style'   => $this->style,
            'class'   => $this->class,
            'colspan' => $this->colspan,
        ]);
    }

    public function isAllowUserHidden(): bool
    {
        return $this->allowUserHidden;
    }

    /**
     * Builds an item menu for show/hiden column.
     *
     * @return View|null
     */
    public function buildItemMenu()
    {
        if (! $this->isAllowUserHidden()) {
            return null;
        }

        return view('orchid::partials.layouts.selectedTd', [
            'title'         => $this->title,
            'slug'          => $this->sluggable(),
            'defaultHidden' => var_export($this->defaultHidden, true),
        ]);
    }

    protected function sluggable(): string
    {
        return Str::slug($this->name);
    }

    /**
     * Prevents the user from hiding a column in the interface.
     */
    public function cantHide(bool $hidden = false): self
    {
        $this->allowUserHidden = $hidden;

        return $this;
    }

    /**
     * @return $this
     */
    public function defaultHidden(bool $hidden = true): self
    {
        $this->defaultHidden = $hidden;

        return $this;
    }

    /**
     * Replace the sort parameter with this column's next sort direction.
     */
    public function buildSortUrl(): string
    {
        $query = request()->collect()->put('sort', revert_sort($this->column))->toArray();

        return url()->current().'?'.http_build_query($query);
    }

    /**
     * @param TD[] $columns
     */
    public static function isShowVisibleColumns($columns): bool
    {
        return collect($columns)
            ->filter(fn ($column) => $column->isAllowUserHidden())
            ->isNotEmpty();
    }

    /**
     * @deprecated is not usage
     *
     * Decides whether a filter can be provided with a complex (array-like) value, or it needs a scalar one.
     */
    protected function isComplexFieldType(Field $field): bool
    {
        return $field instanceof ComplexFieldConcern;
    }

    protected function buildFilterString(): ?string
    {
        $filter = get_filter($this->column);

        if ($filter === null) {
            return null;
        }

        if ($this->callbackFilterValue !== null) {
            return call_user_func($this->callbackFilterValue, $filter);
        }

        if (is_array($filter)) {
            if (isset($filter['start']) || isset($filter['end'])) {
                return ($filter['start'] ?? '').' - '.($filter['end'] ?? '');
            }

            $options = $this->getFilterOptions();
            $filter = array_map(fn ($val) => $options[$val] ?? $val, $filter);

            return implode(', ', $filter);
        }

        return $filter;
    }

    /** @return array<array-key, string|int> */
    private function getFilterOptions(): array
    {
        return ($this->resolveHeadingFilterOptions ?? $this->materializeFilterOptions(...))();
    }

    /**
     * Materialize options and keep a copy of one-shot generators.
     *
     * @return array<array-key, string|int>
     */
    private function materializeFilterOptions(): array
    {
        $options = iterator_to_array($this->filterOptions);

        if ($this->filterOptions instanceof \Generator) {
            $this->filterOptions = $options;
        }

        return $options;
    }
}
