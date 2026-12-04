<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Illuminate\Support\Arr;
use JsonSerializable;
use Orchid\Screen\Concerns\CanSee;

/**
 * Class Layout.
 */
abstract class Layout implements JsonSerializable
{
    use CanSee;

    /**
     * The Main template to display the layer
     * Represents the view() argument.
     *
     * @var view-string
     */
    protected $template;

    /**
     * Nested layers that should be
     * displayed along with it.
     *
     * @var iterable<Layout|string|array<Layout|string>>
     */
    protected $layouts = [];

    /**
     * View data owned by this layout, separate from the screen's repository.
     *
     * @var array<string, mixed>
     */
    protected $variables = [];

    /**
     * Screen query data available to a layout while it builds its view.
     *
     * @var Repository|null
     */
    protected $query;

    /**
     * @return mixed
     */
    abstract public function build(Repository $repository);

    /**
     * @return mixed
     */
    protected function buildAsDeep(Repository $repository)
    {
        $this->query = $repository;

        if (! $this->isSee()) {
            return;
        }

        $build = collect($this->layouts)
            ->map(fn ($layouts) => Arr::wrap($layouts))
            ->map(fn (iterable $layouts, int|string $key) => $this->buildChild($layouts, $key, $repository))
            ->collapse()
            ->all();

        $variables = array_merge($this->variables, [
            'templateSlug' => $this->getSlug(),
            'manyForms'    => $build,
        ]);

        return view($this->template, $variables);
    }

    /**
     * @param iterable<Layout|string|array<Layout|string>> $layouts
     * @param int|string                                   $key
     *
     * @return array<array-key, list<mixed>>
     */
    protected function buildChild(iterable $layouts, $key, Repository $repository)
    {
        return collect($layouts)
            ->flatten()
            ->map(fn ($layout) => is_object($layout) ? $layout : resolve($layout))
            ->filter(fn (self $layout) => $layout->isSee())
            ->reduce(function (array $build, self $layout) use ($key, $repository): array {
                $build[$key][] = $layout->build($repository);

                return $build;
            }, []);
    }

    /**
     * Returns the system layer name.
     * Required to define an asynchronous layer.
     */
    public function getSlug(): string
    {
        return hash('xxh3', json_encode($this, JSON_THROW_ON_ERROR));
    }

    /**
     * @return Layout|null
     */
    public function findBySlug(string $slug)
    {
        if ($slug === $this->getSlug()) {
            return $this;
        }

        // Trying to find the right layer inside
        return collect($this->layouts)
            ->flatten()
            ->map(static function ($layout) use ($slug) {
                $layout = is_object($layout)
                    ? $layout
                    : resolve($layout);

                return $layout->findBySlug($slug);
            })
            ->filter()
            ->filter(static fn ($layout) => $slug === $layout->getSlug())
            ->first();
    }

    /**
     * @return Layout|null
     */
    public function findByType(string $type)
    {
        if (is_subclass_of($this, $type)) {
            return $this;
        }

        // Trying to find the right layer inside
        return collect($this->layouts)
            ->flatten()
            ->map(fn ($layout) => is_object($layout) ? $layout : resolve($layout))
            ->map(fn (Layout $layout) => $layout->findByType($type))
            ->filter()
            ->first();
    }

    /**
     * Return layout properties without the bound query repository.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $props = collect(get_object_vars($this));

        return $props->except(['query'])->toArray();
    }
}
