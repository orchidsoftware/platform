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
        request()->merge(['filter' => ['name' => 'Taylor'], 'sort' => '-id']);

        $query = (new InheritedFilterModel)->filters();

        $this->assertSame('select * from "users" where "name" like ? order by "id" desc', $query->toSql());
        $this->assertSame(['%Taylor%'], $query->getBindings());
    }

    public function testChildFiltersReplaceParentFiltersAndKeepInheritedSorts(): void
    {
        request()->merge(['filter' => ['id' => 1, 'email' => 'taylor@example.com'], 'sort' => 'name']);

        $query = (new ReplacedFiltersModel)->filters();

        $this->assertSame('select * from "users" where "email" = ? order by "name" asc', $query->toSql());
        $this->assertSame(['taylor@example.com'], $query->getBindings());
    }

    public function testChildSortsReplaceParentSortsAndKeepInheritedFilters(): void
    {
        request()->merge(['filter' => ['name' => 'Taylor'], 'sort' => ['id', '-email']]);

        $query = (new ReplacedSortsModel)->filters();

        $this->assertSame('select * from "users" where "name" like ? order by "email" desc', $query->toSql());
        $this->assertSame(['%Taylor%'], $query->getBindings());
    }

    public function testEmptyFiltersDisableInheritedFiltersWithoutDisablingSorts(): void
    {
        request()->merge(['filter' => ['id' => 1], 'sort' => '-name']);

        $query = (new EmptyFiltersModel)->filters();

        $this->assertSame('select * from "users" order by "name" desc', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testEmptyAttributesDisableBothInheritedLists(): void
    {
        request()->merge(['filter' => ['id' => 1], 'sort' => 'name']);

        $query = (new EmptyFilterOptionsModel)->filters();

        $this->assertSame('select * from "users"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testEmptySortsDisableInheritedSortsWithoutDisablingFilters(): void
    {
        request()->merge(['filter' => ['id' => 1], 'sort' => 'name']);

        $query = (new EmptySortsModel)->filters();

        $this->assertSame('select * from "users" where "id" = ?', $query->toSql());
        $this->assertSame([1], $query->getBindings());
    }

    public function testMissingAttributesAllowNoFiltersOrSorts(): void
    {
        request()->merge(['filter' => ['id' => 1], 'sort' => 'name']);

        $query = (new UnconfiguredFilterModel)->filters();

        $this->assertSame('select * from "users"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testExplicitSortsCanUseAHandlerForASingleProperty(): void
    {
        request()->merge(['sort' => ['name', '-id']]);

        $query = (new CustomSortModel)->filters();

        $this->assertSame('select * from "users" order by "name" desc, "id" desc', $query->toSql());
    }

    public function testCustomSortRequiresAnExactPropertyMatch(): void
    {
        request()->merge(['sort' => 'name.path']);

        $query = (new CustomSortModel)->filters();

        $this->assertSame('select * from "users"', $query->toSql());
    }

    public function testUndeclaredColumnsCannotBeFilteredOrSorted(): void
    {
        request()->merge(['filter' => ['password' => 'secret'], 'sort' => '-password']);

        $query = (new AttributedFilterModel)->filters();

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
