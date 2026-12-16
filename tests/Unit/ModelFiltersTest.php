<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\QueryFilter;
use Orchid\Platform\Models\User;
use Orchid\Screen\Layouts\Selection;
use Orchid\Tests\App\Filters\EmailFilter;
use Orchid\Tests\App\Filters\NameFilter;
use Orchid\Tests\App\Layouts\GroupNameAndEmail;
use Orchid\Tests\TestUnitCase;
use stdClass;
use TypeError;

class ModelFiltersTest extends TestUnitCase
{
    public function testOverriddenScopePreservesParentAndQueryChaining(): void
    {
        $user = new class extends User
        {
            #[Scope]
            protected function defaultSort(Builder $query, string $column, string $direction = 'asc'): Builder
            {
                return parent::defaultSort($query, $column, $direction)->orderBy('name');
            }
        };

        $this->assertSame(
            'select * from "users" order by "id" desc, "name" asc',
            $user->newQuery()->defaultSort('id', 'desc')->toSql(),
        );
    }

    public function testNotParamsFiltersApply(): void
    {
        $sql = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $this->assertEquals('select * from "users"', $sql);
    }

    public function testOnlyOneParamsFiltersApply(): void
    {
        request()->merge([
            'name' => 'Alexandr',
        ]);

        $sql = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $this->assertEquals('select * from "users" where "name" = ?', $sql);
    }

    public function testManyParamsFiltersApply(): void
    {
        request()->merge([
            'name'  => 'Alexandr',
            'email' => 'bliz48rus@gmail.com',
        ]);

        $sql = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $this->assertEquals('select * from "users" where "name" = ? and "email" = ?', $sql);
    }

    public function testManyParamsFiltersApplyWithHttpAndDefaultSort(): void
    {
        request()->merge([
            'name'  => 'Alexandr',
            'email' => 'bliz48rus@gmail.com',
        ]);

        $sql = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])
            ->filters()
            ->defaultSort('created_at', 'asc')
            ->toSql();

        $this->assertEquals('select * from "users" where "name" = ? and "email" = ? order by "created_at" asc', $sql);
    }

    public function testDefaultSort(): void
    {
        $sql = User::filters()->defaultSort('created_at')->toSql();

        $this->assertEquals('select * from "users" order by "created_at" asc', $sql);

        $sql = User::filters()->defaultSort('created_at', 'desc')->toSql();

        $this->assertEquals('select * from "users" order by "created_at" desc', $sql);
    }

    public function testDefaultSortWithParams(): void
    {
        request()->merge([
            'sort' => '-created_at',
        ]);

        $sql = User::filters()->defaultSort('created_at')->toSql();

        $this->assertEquals('select * from "users" order by "created_at" desc', $sql);

        request()->merge([
            'sort' => 'created_at',
        ]);

        $sql = User::filters()->defaultSort('created_at', 'desc')->toSql();

        $this->assertEquals('select * from "users" order by "created_at" asc', $sql);
    }

    public function testFiltersApplySomeSelection(): void
    {
        request()->merge([
            'name'  => 'Alexandr',
            'email' => 'bliz48rus@gmail.com',
        ]);

        $sqlApply = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $sqlSelection = User::filtersApplySelection(GroupNameAndEmail::class)->toSql();

        $this->assertSame($sqlApply, $sqlSelection);
    }

    public function testShortFilters(): void
    {
        request()->merge([
            'name'  => 'Alexandr',
            'email' => 'bliz48rus@gmail.com',
        ]);

        $sqlApply = User::filtersApply([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $shortSqlApply = User::filters([
            NameFilter::class,
            EmailFilter::class,
        ])->toSql();

        $this->assertSame($sqlApply, $shortSqlApply);

        $sqlSelection = User::filtersApplySelection(GroupNameAndEmail::class)->toSql();
        $shortSqlSelection = User::filters(GroupNameAndEmail::class)->toSql();

        $this->assertSame($sqlSelection, $shortSqlSelection);
    }

    public function testQueryFilterCanBeAppliedWithoutAScreen(): void
    {
        $filter = new class extends QueryFilter
        {
            public function run(Builder $builder): Builder
            {
                return $builder->whereNotNull('email_verified_at');
            }
        };

        $query = User::filters([$filter]);

        $this->assertSame(
            'select * from "users" where "email_verified_at" is not null',
            $query->toSql(),
        );
    }

    public function testSelectionCanYieldFilterClassesAndInstances(): void
    {
        request()->merge(['name' => 'Jane', 'email' => 'jane@example.com']);

        $selection = new class extends Selection
        {
            public function filters(): iterable
            {
                yield NameFilter::class;
                yield new EmailFilter;
            }
        };

        $query = User::filtersApply($selection);

        $this->assertSame('select * from "users" where "name" = ? and "email" = ?', $query->toSql());
        $this->assertSame(['Jane', 'jane@example.com'], $query->getBindings());
    }

    public function testInvalidSelectionCannotSilentlySkipFilters(): void
    {
        $this->app->instance(GroupNameAndEmail::class, new stdClass);

        $this->expectException(TypeError::class);

        User::filters(GroupNameAndEmail::class);
    }
}
