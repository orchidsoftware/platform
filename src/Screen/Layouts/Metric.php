<?php

declare(strict_types=1);

namespace Orchid\Screen\Layouts;

use Illuminate\View\View;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;

/**
 * Class Metric.
 */
class Metric extends Layout
{
    protected $template = 'orchid::layouts.metric';

    /**
     * Optional heading shared by the metric values in the layout.
     *
     * @var string|null
     */
    protected $title;

    /**
     * Repository keys used to load the metric values in display order.
     *
     * @var array<string>
     */
    protected $labels = [];

    /**
     * Initialize the labels displayed by the metric layout.
     *
     * @param array<string> $labels
     */
    public function __construct(array $labels)
    {
        $this->labels = $labels;
    }

    /**
     * @return View|null
     */
    public function build(Repository $repository)
    {
        $this->query = $repository;

        if (! $this->isSee() || empty($this->labels)) {
            return null;
        }

        $metrics = collect($this->labels)->map(function (string $value) use ($repository) {
            $metric = $repository->getContent($value, '');

            if (is_array($metric) && isset($metric['diff']) && (float) $metric['diff'] !== 0.0) {
                $metric['formattedDiff'] = round($metric['diff'], 2);
            }

            return $metric;
        });

        return view($this->template, [
            'title'   => $this->title,
            'metrics' => $metrics,
        ]);
    }

    public function title(string $title): Metric
    {
        $this->title = $title;

        return $this;
    }
}
