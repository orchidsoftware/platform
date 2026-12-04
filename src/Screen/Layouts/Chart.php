<?php

declare(strict_types=1);

namespace Orchid\Screen\Layouts;

use Illuminate\View\View;
use InvalidArgumentException;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;

/**
 * @phpstan-consistent-constructor
 */
class Chart extends Layout
{
    /**
     * The option that controls the chart gradient.
     */
    private const string GRADIENT_OPTION = 'gradient';

    /**
     * The option that limits the number of slices.
     */
    private const string MAX_SLICES_OPTION = 'maxSlices';

    /**
     * Compare categories with bars. Supports horizontal or stacked bars.
     */
    public const TYPE_BAR = 'bar';

    /**
     * Show how values change across ordered labels.
     */
    public const TYPE_LINE = 'line';

    /**
     * Show proportions as slices. Requires one dataset.
     */
    public const TYPE_PIE = 'pie';

    /**
     * Show proportions in a segmented bar. Requires one dataset.
     */
    public const TYPE_PERCENTAGE = 'percentage';

    /**
     * Combine bar and line datasets on the same axes.
     */
    public const TYPE_MIXED = 'mixed';

    protected $template = 'orchid::layouts.chart';

    /**
     * Repository key for the labels, datasets, and markers.
     */
    protected string $target = '';

    protected ?string $title = null;

    protected ?string $description = null;

    /**
     * Type used to validate the chart options and dataset count.
     *
     * @var self::TYPE_*
     */
    protected string $type = self::TYPE_LINE;

    protected bool $export = false;

    /**
     * Options use the same names as Orchid Charts.
     *
     * @var array<string, mixed>
     */
    protected array $options = [
        'height' => 250,
        'colors' => [
            '#2ec7c9', '#7855a6', '#5ab1ef', '#ffb980', '#d87a80',
            '#8d98b3', '#e5cf0d', '#97b552', '#95706d', '#dc69aa',
            '#07a2a4', '#9a7fd1', '#588dd5', '#f5994e', '#c05050',
            '#59678c', '#c9ab00', '#7eb00a', '#6f5553', '#c14089',
        ],
    ];

    /**
     * Reference markers added to those already in the chart data.
     *
     * @var list<array<string, mixed>>
     */
    protected array $markers = [];

    public static function make(string $target, ?string $title = null): static
    {
        return (new static)->target($target)->title($title);
    }

    public function target(string $target): static
    {
        $this->target = $target;

        return $this;
    }

    public function title(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function type(string $type): static
    {
        if (! in_array($type, [
            self::TYPE_LINE,
            self::TYPE_BAR,
            self::TYPE_MIXED,
            self::TYPE_PIE,
            self::TYPE_PERCENTAGE,
        ], true)) {
            throw new InvalidArgumentException("Unsupported chart type: {$type}");
        }

        $this->type = $type;

        return $this;
    }

    /**
     * Merge presentation options without replacing earlier settings.
     *
     * @param array<string, mixed> $options
     */
    public function options(array $options): static
    {
        $this->options = array_replace($this->options, $options);

        return $this;
    }

    /**
     * Set the height in pixels.
     */
    public function height(int $height): static
    {
        return $this->options(['height' => $height]);
    }

    /**
     * @param array<string> $colors
     */
    public function colors(array $colors): static
    {
        return $this->options(['colors' => array_values($colors)]);
    }

    /**
     * Toggle the gradient or set either endpoint opacity between 0 and 1.
     *
     * @param bool|array<string, scalar> $gradient
     */
    public function gradient(bool|array $gradient = true): static
    {
        return $this->options([self::GRADIENT_OPTION => $gradient]);
    }

    public function smooth(bool $smooth = true): static
    {
        return $this->options(['smooth' => $smooth]);
    }

    public function dots(bool $dots = true): static
    {
        return $this->options(['dots' => $dots]);
    }

    public function stacked(bool $stacked = true): static
    {
        return $this->options(['stacked' => $stacked]);
    }

    public function legend(bool $legend = true): static
    {
        return $this->options(['legend' => $legend]);
    }

    /**
     * Limit the number of segments in pie and percentage charts.
     */
    public function maxSlices(int $maxSlices): static
    {
        return $this->options([self::MAX_SLICES_OPTION => $maxSlices]);
    }

    /**
     * Add a labeled reference value to the chart data.
     *
     * @param array<string, mixed> $options
     */
    public function marker(string $label, int|float $value, array $options = []): static
    {
        $this->markers[] = ['label' => $label, 'value' => $value] + $options;

        return $this;
    }

    public function export(bool $export = true): static
    {
        $this->export = $export;

        return $this;
    }

    /** @return View|null */
    public function build(Repository $repository)
    {
        $this->query = $repository;

        if (! $this->isSee()) {
            return null;
        }

        $data = $repository->getContent($this->target);

        if (! is_array($data)
            || ! is_array($data['labels'] ?? null)
            || ! is_array($data['datasets'] ?? null)) {
            throw new InvalidArgumentException("Chart [{$this->target}] expects labels and datasets.");
        }

        $this->validateOptions();
        $data = $this->normalizeData($data);

        return view($this->template, [
            'title'       => __($this->title ?? ''),
            'description' => __($this->description ?? ''),
            'export'      => $this->export,
            'height'      => (int) $this->options['height'],
            'chart'       => [
                'type'    => $this->type,
                'options' => $this->options,
                'data'    => $data,
            ],
        ]);
    }

    private function validateOptions(): void
    {
        $supported = $this->supportedOptions();

        foreach ($this->options as $option => $value) {
            if (! in_array($option, $supported, true)) {
                throw new InvalidArgumentException("Unsupported {$this->type} chart option: {$option}");
            }

            if (! $this->validOptionValue($option, $value)) {
                throw new InvalidArgumentException("Invalid type for chart option: {$option}");
            }
        }

        $this->validateGradient();
    }

    /** @return list<string> */
    private function supportedOptions(): array
    {
        $axes = ['axes', 'grid', 'valueLabels', 'frameless'];

        return ['height', 'width', 'colors', 'legend', 'tooltip', ...match ($this->type) {
            self::TYPE_LINE => [
                ...$axes,
                'smooth',
                'dots',
                'dotSize',
                'line',
                'area',
                self::GRADIENT_OPTION,
                'strokeWidth',
            ],
            self::TYPE_BAR        => [...$axes, 'stacked', 'horizontal', 'radius'],
            self::TYPE_MIXED      => [...$axes, self::GRADIENT_OPTION],
            self::TYPE_PIE        => [self::MAX_SLICES_OPTION, 'startAngle', 'padAngle'],
            self::TYPE_PERCENTAGE => [self::MAX_SLICES_OPTION],
        }];
    }

    private function validOptionValue(string $option, mixed $value): bool
    {
        return match ($option) {
            'height',
            'width',
            'dotSize',
            'strokeWidth',
            'radius',
            self::MAX_SLICES_OPTION,
            'startAngle',
            'padAngle'            => self::isFiniteNumber($value),
            'colors'              => is_array($value) && array_is_list($value),
            self::GRADIENT_OPTION => is_bool($value) || is_array($value),
            default               => is_bool($value),
        };
    }

    private function validateGradient(): void
    {
        $gradient = $this->options[self::GRADIENT_OPTION] ?? null;

        if (! is_array($gradient)) {
            return;
        }

        foreach ($gradient as $endpoint => $opacity) {
            if (! in_array($endpoint, ['fromOpacity', 'toOpacity'], true)
                || ! self::isFiniteNumber($opacity) || $opacity < 0 || $opacity > 1) {
                throw new InvalidArgumentException(
                    'Chart gradient expects fromOpacity and toOpacity between 0 and 1.'
                );
            }
        }
    }

    private static function isFiniteNumber(mixed $value): bool
    {
        return is_int($value) || (is_float($value) && is_finite($value));
    }

    /**
     * @param array{labels: array<mixed>, datasets: array<mixed>, ...} $data
     *
     * @return array<string, mixed>
     */
    private function normalizeData(array $data): array
    {
        if (in_array($this->type, [self::TYPE_PIE, self::TYPE_PERCENTAGE], true)
            && count($data['datasets']) !== 1) {
            throw new InvalidArgumentException("A {$this->type} chart requires exactly one dataset.");
        }

        // Reindex PHP collections so the transport always contains JSON arrays.
        $data['labels'] = array_values($data['labels']);
        $labelCount = count($data['labels']);
        $datasets = [];

        foreach ($data['datasets'] as $dataset) {
            if (! is_array($dataset) || ! is_array($dataset['values'] ?? null)) {
                throw new InvalidArgumentException(
                    "Chart [{$this->target}] expects an array of dataset values."
                );
            }

            $dataset['values'] = array_values(array_map(
                fn ($value) => is_numeric($value) ? $value + 0 : $value,
                $dataset['values'],
            ));

            if (count($dataset['values']) !== $labelCount) {
                throw new InvalidArgumentException(
                    "Chart [{$this->target}] requires a value for every label in each dataset."
                );
            }

            $datasets[] = $dataset;
        }

        $data['datasets'] = $datasets;

        if ($this->markers !== []) {
            $data['markers'] = array_merge($data['markers'] ?? [], $this->markers);
        }

        return $data;
    }
}
