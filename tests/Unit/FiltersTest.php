<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use App\Orchid\Filters\RoleFilter;
use Orchid\Platform\Models\Role;
use Orchid\Platform\Models\User;
use Orchid\Tests\App\Filters\NameFilter;
use Orchid\Tests\App\Filters\PatternFilter;
use Orchid\Tests\App\Filters\WithoutDisplayFilter;
use Orchid\Tests\TestUnitCase;

class FiltersTest extends TestUnitCase
{
    public function testAnExactCreationDateIncludesTheEntireDay(): void
    {
        User::factory()->create(['created_at' => '2026-01-14 23:59:59']);
        $user = User::factory()->create(['created_at' => '2026-01-15 23:59:59']);
        User::factory()->create(['created_at' => '2026-01-16 00:00:00']);

        request()->replace(['filter' => ['created_at' => '2026-01-15']]);

        $this->assertSame([$user->getKey()], User::filter()->pluck('id')->all());
    }

    public function testUsersCanBeFilteredByCreationDateWithoutAnEndDate(): void
    {
        User::factory()->create(['created_at' => '2025-12-31 23:59:59']);
        $first = User::factory()->create(['created_at' => '2026-01-01 00:00:00']);
        $later = User::factory()->create(['created_at' => '2026-02-01 12:00:00']);

        request()->replace(['filter' => ['created_at' => ['from' => '2026-01-01']]]);

        $this->assertSame(
            [$first->getKey(), $later->getKey()],
            User::filter()->orderBy('created_at')->pluck('id')->all(),
        );
    }

    public function testRoleFilterFiltersAndDisplaysSelectedRole(): void
    {
        $other = Role::factory()->create(['name' => 'Other role']);
        $selected = Role::factory()->create(['name' => 'Selected role']);
        $otherUser = User::factory()->create();
        $selectedUser = User::factory()->create();

        $otherUser->addRole($other);
        $selectedUser->addRole($selected);

        request()->merge([
            'role' => $selected->getKey(),
        ]);

        $filter = new RoleFilter;

        $this->assertSame([$selectedUser->getKey()], $filter->run(User::query())->pluck('id')->all());
        $this->assertSame('Roles: Selected role', $filter->value());
    }

    public function testFilterWithoutParametersAppliesWithoutReadingUnrelatedInput(): void
    {
        request()->replace(['sort' => '-email']);

        $filter = new WithoutDisplayFilter;

        $this->assertTrue($filter->shouldApply());
        $this->assertSame([], $filter->query());
        $this->assertStringNotContainsString('-email', $filter->value());
        $this->assertSame(request()->url().'?sort=-email', $filter->resetLink());
    }

    public function testFormValuesDoNotReplaceTheAppliedFilterValue(): void
    {
        request()->replace(['name' => 'Jane']);

        $filter = new class extends NameFilter
        {
            public function query(): iterable
            {
                return ['name' => 'Joan'];
            }
        };

        $this->assertStringContainsString('value="Joan"', $filter->render());
        $this->assertSame('Name: Jane', $filter->value());
    }

    public function testSimpleValue(): void
    {
        request()->merge([
            'name' => 'Alexandr',
        ]);

        $value = (new NameFilter)->value();

        $this->assertEquals('Name: Alexandr', $value);
    }

    public function testMultipleValue(): void
    {
        request()->merge([
            'name' => [
                'Alexandr',
                'Alena',
            ],
        ]);

        $value = (new NameFilter)->value();

        $this->assertEquals('Name: Alexandr,Alena', $value);
    }

    public function testWithoutDisplayName(): void
    {
        $name = (new WithoutDisplayFilter)->name();

        $this->assertEquals('WithoutDisplayFilter', $name);
    }

    public function testPatternValue(): void
    {
        request()->merge([
            'pattern' => [
                'city' => 'Yelets',
                'name' => 'Alexandr',
            ],
        ]);

        $sql = User::filter([
            new PatternFilter(['pattern.*']),
        ])->toSql();

        $this->assertStringContainsString('"pattern" = ?', $sql);
    }

    public function testPatternWithoutChildValue(): void
    {
        request()->merge([
            'pattern' => 'any',
        ]);

        $sql = User::filter([
            new PatternFilter(['pattern.*']),
        ])->toSql();

        $this->assertStringNotContainsString('"pattern" = ?', $sql);
    }

    public function testPatternWithNestedValue(): void
    {
        request()->merge([
            'test.pattern.name' => 'any',
        ]);

        $sql = User::filter([
            new PatternFilter(['*.pattern.*']),
        ])->toSql();

        $this->assertStringContainsString('"pattern" = ?', $sql);
    }
}
