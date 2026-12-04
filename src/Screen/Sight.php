<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;

class Sight extends Cell
{
    /**
     * Builds a column heading.
     *
     * @return View
     */
    public function buildDt()
    {
        return view('orchid::partials.layouts.dt', [
            'column'  => $this->column,
            'title'   => $this->title,
            'popover' => $this->popover,
        ]);
    }

    /**
     * Builds content for the column.
     *
     * @param Repository|Model|array<array-key, mixed> $repository
     *
     * @return string|Htmlable|null
     */
    public function buildDd($repository)
    {
        $value = $this->render
            ? $this->handler($repository)
            : $this->getDefaultContent($repository);

        return $this->render === null
            ? e($value)
            : $value;
    }
}
