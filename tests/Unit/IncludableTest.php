<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Http\Request;
use Orchid\Filters\Attributes\Includable;
use Orchid\Filters\HttpFilter;
use Orchid\Platform\Models\Role;
use Orchid\Platform\Models\User;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;

class IncludableTest extends TestUnitCase
{
    public function testNestedIncludesAreLoadedOnceForTheEntireResult(): void
    {
        $role = Role::factory()->create();
        $users = User::factory()->count(2)->create();
        $role->users()->attach($users->modelKeys());

        request()->replace(['include' => 'roles, roles.users,unknown,roles.users']);
        $this->expectsDatabaseQueryCount(3);

        $results = IncludableUser::filter()->whereKey($users->modelKeys())->get();

        $this->assertCount(2, $results);
        foreach ($results as $user) {
            $this->assertTrue($user->relationLoaded('roles'));
            $this->assertTrue($user->roles->sole()->relationLoaded('users'));
        }
    }

    public function testNestedIncludesPreserveExistingConstraints(): void
    {
        $user = User::factory()->create();
        $visible = Role::factory()->create();
        $user->addRole($visible);
        $user->addRole(Role::factory()->create());

        request()->replace(['include' => 'roles.users']);

        $result = IncludableUser::with(['roles' => fn ($roles) => $roles->whereKey($visible->getKey())])
            ->filter()
            ->whereKey($user->getKey())->sole();

        $this->assertSame([$visible->getKey()], $result->roles->modelKeys());
        $this->assertTrue($result->roles->sole()->relationLoaded('users'));
    }

    public function testLoadIncludesLoadsOnlyMissingRelationsOnTheSameModel(): void
    {
        $user = User::factory()->create();
        $user->addRole(Role::factory()->create());
        $loadedUser = IncludableUser::with('roles')->whereKey($user->getKey())->sole();

        request()->replace(['include' => 'roles.users']);
        $this->expectsDatabaseQueryCount(1);

        $this->assertSame($loadedUser, $loadedUser->loadIncludes());
        $this->assertTrue($loadedUser->roles->sole()->relationLoaded('users'));
        $loadedUser->loadIncludes();
    }

    #[TestWith([null])]
    #[TestWith([['roles']])]
    #[TestWith(['roles.users.roles'])]
    #[TestWith(['roles:id'])]
    #[TestWith(['*'])]
    #[TestWith(['roles:id,*'])]
    #[TestWith(['roles.users.roles,roles:id,*'])]
    public function testInvalidOrUnlistedPathsAreIgnored(mixed $include): void
    {
        request()->replace(['include' => $include]);

        $this->assertSame([], IncludableUser::filter()->getEagerLoads());
    }

    public function testMixedIncludesLoadOnlyTheRequestedRelationWithItsUsualColumns(): void
    {
        $user = User::factory()->create();
        $user->addRole(Role::factory()->create(['name' => 'Editor']));

        request()->replace(['include' => 'roles,roles:id,*']);

        $result = IncludableUser::filter()->whereKey($user->getKey())->sole();

        $this->assertTrue($result->relationLoaded('roles'));
        $role = $result->roles->sole();
        $this->assertSame('Editor', $role->getAttribute('name'));
        $this->assertFalse($role->relationLoaded('users'));
    }

    public function testOnlyExplicitlyAllowedPathsAreLoaded(): void
    {
        request()->replace(['include' => 'roles.users']);

        $this->assertSame([], User::filter()->getEagerLoads());
        $this->assertSame([], IncludableUser::filter(includable: ['roles'])->getEagerLoads());
        $this->assertSame([], IncludableUser::filterOnly(sortableBy: ['id'])->getEagerLoads());
        $this->assertSame([], User::factory()->create()->loadIncludes(['roles'])->getRelations());
    }

    public function testLoadIncludesAcceptsALocalListWithoutAModelAttribute(): void
    {
        $user = User::factory()->create();
        request()->replace(['include' => 'roles']);

        $this->expectsDatabaseQueryCount(1);
        $this->assertSame($user, $user->loadIncludes(['roles']));
        $this->assertTrue($user->relationLoaded('roles'));
    }

    public function testLocalIncludesUseTheSuppliedRequest(): void
    {
        $request = new Request(['include' => 'roles']);
        $filter = new HttpFilter($request);

        $this->assertArrayHasKey('roles', User::filterOnly(request: $request, includable: ['roles'])->getEagerLoads());
        $this->assertArrayHasKey('roles', User::filter(httpFilter: $filter, includable: ['roles'])->getEagerLoads());
        $this->assertSame([], User::filter(httpFilter: $filter)->getEagerLoads());
    }

    public function testLocalSortingKeepsTheIncludeRestrictionsOfTheHttpFilter(): void
    {
        $filter = (new HttpFilter(new Request(['include' => 'roles'])))->withOptions(includable: []);

        $query = IncludableUser::filter(httpFilter: $filter, sortableBy: ['id']);

        $this->assertSame([], $query->getEagerLoads());
    }

    public function testAnEmptyListDisablesInheritedIncludes(): void
    {
        request()->replace(['include' => 'roles']);

        $this->assertArrayHasKey('roles', InheritedIncludesUser::filter()->getEagerLoads());
        $this->assertSame([], NoIncludesUser::filter()->getEagerLoads());
        $this->assertSame([], IncludableUser::filter(includable: [])->getEagerLoads());
    }
}

#[Includable(['roles', 'roles.users'])]
class IncludableUser extends User {}

class InheritedIncludesUser extends IncludableUser {}

#[Includable([])]
class NoIncludesUser extends IncludableUser {}
