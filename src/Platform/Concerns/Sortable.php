<?php

declare(strict_types=1);

namespace Orchid\Platform\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use SortDirection;

trait Sortable
{
    /**
     * Get the column name for sorting.
     */
    public function getSortColumnName(): string
    {
        return 'order';
    }

    /**
     * Get the value of the sorting column.
     */
    public function getSortColumnValue(): ?int
    {
        return $this->{$this->getSortColumnName()};
    }

    /**
     * Set the sort column value.
     *
     * @param int $sortOrder The new sort column value.
     *
     * @return $this
     */
    public function setSortColumn(int $sortOrder): static
    {
        $this->{$this->getSortColumnName()} = $sortOrder;

        return $this;
    }

    /**
     * Scope a query to sort the results by the sort column.
     *
     * @param Builder<static>      $query
     * @param SortDirection|string $direction
     *
     * @return Builder<static>
     */
    #[Scope]
    protected function sorted($query, $direction = 'ASC')
    {
        // @phpstan-ignore argument.type (Laravel normalizes and validates sort directions.)
        return $query->orderBy($this->getSortColumnName(), $direction);
    }
}
