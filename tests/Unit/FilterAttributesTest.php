<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\Sort;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Tests\TestUnitCase;

class FilterAttributesTest extends TestUnitCase
{
    public function testFiltersAndSortsAreInheritedThroughMultipleLevels(): void
    {
        request()->replace([
            'filter' => ['name' => 'Taylor'],
            'sort'   => '-id',
        ]);

        $query = InheritedFilterModel::filters();

        $this->assertSame(
            'select * from "users" where "name" like ? order by "id" desc',
            $query->toSql(),
        );
        $this->assertSame(['%Taylor%'], $query->getBindings());
    }

    public function testChildFiltersReplaceParentFiltersAndKeepInheritedSorts(): void
    {
        request()->replace([
            'filter' => ['id' => 1, 'email' => 'taylor@example.com'],
            'sort'   => 'name',
        ]);

        $query = ReplacedFiltersModel::filters();

        $this->assertSame(
            'select * from "users" where "email" = ? order by "name" asc',
            $query->toSql(),
        );
        $this->assertSame(['taylor@example.com'], $query->getBindings());
    }

    public function testChildSortsReplaceParentSortsAndKeepInheritedFilters(): void
    {
        request()->replace([
            'filter' => ['name' => 'Taylor'],
            'sort'   => ['id', '-email'],
        ]);

        $query = ReplacedSortsModel::filters();

        $this->assertSame(
            'select * from "users" where "name" like ? order by "email" desc',
            $query->toSql(),
        );
        $this->assertSame(['%Taylor%'], $query->getBindings());
    }

    public function testEmptyFiltersDisableInheritedFiltersWithoutDisablingSorts(): void
    {
        request()->replace([
            'filter' => ['id' => 1],
            'sort'   => '-name',
        ]);

        $query = EmptyFiltersModel::filters();

        $this->assertSame('select * from "users" order by "name" desc', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testEmptyAttributesDisableBothInheritedLists(): void
    {
        request()->replace([
            'filter' => ['id' => 1],
            'sort'   => 'name',
        ]);

        $query = EmptyFilterOptionsModel::filters();

        $this->assertSame('select * from "users"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testEmptySortsDisableInheritedSortsWithoutDisablingFilters(): void
    {
        request()->replace([
            'filter' => ['id' => 1],
            'sort'   => 'name',
        ]);

        $query = EmptySortsModel::filters();

        $this->assertSame('select * from "users" where "id" = ?', $query->toSql());
        $this->assertSame([1], $query->getBindings());
    }

    public function testMissingAttributesAllowNoFiltersOrSorts(): void
    {
        request()->replace([
            'filter' => ['id' => 1],
            'sort'   => 'name',
        ]);

        $query = UnconfiguredFilterModel::filters();

        $this->assertSame('select * from "users"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testExplicitSortsCanUseAHandlerForASingleProperty(): void
    {
        request()->replace(['sort' => ['name', '-id']]);

        $query = CustomSortModel::filters();

        $this->assertSame(
            'select * from "users" order by "name" desc, "id" desc',
            $query->toSql(),
        );
    }

    public function testCustomSortRequiresAnExactPropertyMatch(): void
    {
        request()->replace(['sort' => 'name.path']);

        $query = CustomSortModel::filters();

        $this->assertSame('select * from "users"', $query->toSql());
    }

    public function testUndeclaredColumnsCannotBeFilteredOrSorted(): void
    {
        request()->replace([
            'filter' => ['password' => 'secret'],
            'sort'   => '-password',
        ]);

        $query = AttributedFilterModel::filters();

        $this->assertSame('select * from "users"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }
}

class UnconfiguredFilterModel extends Model
{
    use Filterable;

    protected $table = 'users';
}

#[FilterableBy(['id' => Where::class, 'name' => Like::class])]
#[SortableBy(['id', 'name'])]
class AttributedFilterModel extends UnconfiguredFilterModel {}

class ChildFilterModel extends AttributedFilterModel {}

class InheritedFilterModel extends ChildFilterModel {}

#[FilterableBy(['email' => Where::class])]
class ReplacedFiltersModel extends AttributedFilterModel {}

#[SortableBy(['email'])]
class ReplacedSortsModel extends AttributedFilterModel {}

#[FilterableBy([])]
class EmptyFiltersModel extends AttributedFilterModel {}

#[SortableBy([])]
class EmptySortsModel extends AttributedFilterModel {}

#[FilterableBy([])]
#[SortableBy([])]
class EmptyFilterOptionsModel extends AttributedFilterModel {}

#[SortableBy(['id', 'name' => ReverseSort::class])]
class CustomSortModel extends UnconfiguredFilterModel {}

final class ReverseSort implements Sort
{
    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderBy($property, $direction === 'desc' ? 'asc' : 'desc');
    }
}
