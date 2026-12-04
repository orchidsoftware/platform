<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Collection;
use Orchid\Platform\Models\Role;
use Orchid\Screen\Fields\Select;
use Orchid\Tests\App\Enums\RoleNames;
use Orchid\Tests\App\Role as RoleWithEnum;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

/**
 * Class SelectTest.
 */
class SelectWithEnumTest extends TestFieldsUnitCase
{
    use WithFaker;
    /**
     * @var Collection<int, RoleWithEnum>
     */
    protected $roles;

    protected function setUp(): void
    {
        parent::setUp();

        collect(RoleNames::cases())
            ->each(function (RoleNames $roleName): void {
                $attributes = Role::factory()->make([
                    'name' => $roleName->value,
                ])->toArray();

                Role::query()->updateOrCreate(
                    ['name' => $roleName->value],
                    $attributes
                );
            });

        $this->roles = RoleWithEnum::query()
            ->whereIn('name', collect(RoleNames::cases())->map->value->all())
            ->get();
    }

    public function testEmptyFromModel(): void
    {
        $select = Select::make('choice')
            ->empty('empty')
            ->fromModel(RoleWithEnum::class, 'name');

        $view = self::minifyRenderField($select);

        foreach ($this->roles as $role) {
            $option = $this->stringOption($role->name->value, $role->id);
            $this->assertStringContainsString($option, $view);
        }

        $option = $this->stringOption('empty');
        $this->assertStringContainsString($option, $view);
    }

    public function testFromQueryCanUseEnumAttributeAsKey(): void
    {
        $select = Select::make('choice')
            ->fromQuery(RoleWithEnum::query(), 'name', 'name')
            ->value('admin');

        $view = self::minifyRenderField($select);

        $this->assertStringContainsString('<option value="admin" selected>admin</option>', $view);
        $this->assertStringContainsString('<option value="user">user</option>', $view);
    }

    public function testLazyFromModelCanSelectEnumAttributeValue(): void
    {
        /** @var RoleWithEnum $role */
        $role = $this->roles->random();

        $select = Select::make('choice')
            ->value($role->id)
            ->fromModel(RoleWithEnum::class, 'name')
            ->lazy();

        $view = self::minifyRenderField($select);

        $this->assertStringContainsString('<option selected value="'.$role->id.'">'.$role->name->value.'</option>', $view);
    }

    public function testLazyFromModelCanUseEnumAttributeAsKey(): void
    {
        /** @var RoleWithEnum $role */
        $role = $this->roles->random();

        $select = Select::make('choice')
            ->value($role)
            ->fromModel(RoleWithEnum::class, 'name', 'name')
            ->lazy();

        $view = self::minifyRenderField($select);

        $this->assertStringContainsString('<option selected value="'.$role->name->value.'">'.$role->name->value.'</option>', $view);
    }

    public function testFromModelSelectsBackedEnumKey(): void
    {
        $select = Select::make('choice')
            ->value(RoleNames::Admin)
            ->fromModel(RoleWithEnum::class, 'name', 'name');

        $view = self::minifyRenderField($select);

        $this->assertStringContainsString('<option value="admin" selected>admin</option>', $view);
    }

    public function testLazyFromModelSelectsBackedEnumKey(): void
    {
        $select = Select::make('choice')
            ->value(RoleNames::Admin)
            ->fromModel(RoleWithEnum::class, 'name', 'name')
            ->lazy();

        $view = self::minifyRenderField($select);

        $this->assertStringContainsString('<option selected value="admin">admin</option>', $view);
    }

    private function stringOption(string $name, string $value = ''): string
    {
        $option = '<option value="%s">%s</option>';

        return sprintf($option, $value, $name);
    }
}
