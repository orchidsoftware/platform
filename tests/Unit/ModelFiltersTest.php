<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Platform\Models\User;
use Orchid\Tests\App\Filters\EmailFilter;
use Orchid\Tests\App\Filters\NameFilter;
use Orchid\Tests\App\Layouts\GroupNameAndEmail;
use Orchid\Tests\TestUnitCase;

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

    public function testFilterScopesAcceptListsAndSelections(): void
    {
        request()->merge(['name' => 'Jane', 'email' => 'jane@example.com']);

        foreach ([
            User::filters([NameFilter::class, EmailFilter::class]),
            User::filters(GroupNameAndEmail::class),
            User::filtersApply(new GroupNameAndEmail),
            User::filtersApply(GroupNameAndEmail::class),
            User::filtersApplySelection(GroupNameAndEmail::class),
        ] as $query) {
            $this->assertSame('select * from "users" where "name" = ? and "email" = ?', $query->toSql());
            $this->assertSame(['Jane', 'jane@example.com'], $query->getBindings());
        }
    }
}
