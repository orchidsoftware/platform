<?php

declare(strict_types=1);

namespace Orchid\Platform\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Tabuna\Breadcrumbs\Crumb;
use Tabuna\Breadcrumbs\Manager;

class Breadcrumbs extends Component
{
    /**
     * The maximum number of breadcrumbs shown before collapsing into a dropdown.
     */
    private const int MAX_VISIBLE_WITHOUT_COLLAPSE = 3;

    /**
     * The number of breadcrumbs kept before the dropdown.
     */
    private const int ITEMS_BEFORE_DROPDOWN = 1;

    /**
     * The number of breadcrumbs kept after the dropdown.
     */
    private const int ITEMS_AFTER_DROPDOWN = 2;

    /**
     * The prepared breadcrumb items for the view.
     *
     * @var Collection<int, covariant array{breadcrumb: Crumb, current: bool}|array{breadcrumbs: Collection<int, Crumb>}>
     */
    public Collection $items;

    /**
     * Create a new component instance.
     */
    public function __construct(Manager $manager)
    {
        $this->items = $this->resolveBreadcrumbs($manager)
            ->pipe($this->collapse(...));
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('orchid::components.breadcrumbs');
    }

    /**
     * Determine if the component should be rendered.
     */
    public function shouldRender(): bool
    {
        return $this->items->isNotEmpty();
    }

    /**
     * Resolve the current breadcrumbs from the manager.
     *
     * @return Collection<int, Crumb>
     */
    private function resolveBreadcrumbs(Manager $manager): Collection
    {
        return $manager->has()
            ? $manager->current()->values()
            : collect();
    }

    /**
     * Collapse the breadcrumbs into a compact representation when necessary.
     *
     * @param Collection<int, Crumb> $breadcrumbs
     *
     * @return Collection<int, covariant array{breadcrumb: Crumb, current: bool}|array{breadcrumbs: Collection<int, Crumb>}>
     */
    private function collapse(Collection $breadcrumbs): Collection
    {
        $last = $breadcrumbs->count() - 1;
        $items = $breadcrumbs->map(fn (Crumb $breadcrumb, int $index) => [
            'breadcrumb' => $breadcrumb,
            'current'    => $index === $last,
        ]);

        if ($items->count() <= self::MAX_VISIBLE_WITHOUT_COLLAPSE) {
            return $items;
        }

        return collect([
            ...$items->take(self::ITEMS_BEFORE_DROPDOWN),
            ['breadcrumbs' => $breadcrumbs->slice(self::ITEMS_BEFORE_DROPDOWN, -self::ITEMS_AFTER_DROPDOWN)->values()],
            ...$items->take(-self::ITEMS_AFTER_DROPDOWN),
        ]);
    }
}
