<?php

namespace Orchid\Screen\Components\Cells;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class Text extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        protected mixed $value,
        protected ?string $title = null,
        protected ?string $text = null,
        protected ?int $words = 30,
        protected ?int $clamp = 5,
    ) {}

    /**
     * Get the view/contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return Blade::render('<div class="cell-text" @if($clamp) style="--cell-lines: {{ $clamp }}" @endif>
                              @empty(!$title)<strong>{{ $title }}</strong>@endempty
                              <span class="text-muted">{{ $text }}</span></div>', [
            'clamp' => $this->clamp >= 1 && $this->clamp <= 5 ? $this->clamp : null,
            'title' => $this->title ? Str::of($this->value->getContent($this->title))->words($this->words) : '',
            'text'  => Str::of($this->value->getContent($this->text))->words($this->words),
        ]);
    }
}
