<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\App;

use Illuminate\Support\Facades\Route;
use Orchid\Platform\Models\User;
use Orchid\Tests\App\Screens\ModelRouteBindScreen;
use Orchid\Tests\App\Screens\ModelRouteParamBindScreen;
use Orchid\Tests\App\Screens\RouteResolveScreen;
use Orchid\Tests\TestFeatureCase;

class RouteResolveScreenTest extends TestFeatureCase
{
    public function testResolveModel(): void
    {
        Route::screen('route-resolve/{resolve}', RouteResolveScreen::class)
            ->name('route-resolve');

        $this->post(route('route-resolve', [
            'method'  => 'resolveModel',
            'resolve' => 'test',
        ]))
            ->assertOk()
            ->assertDontSee('test')
            ->assertSee('Hello Word');
    }

    public function testImplicitBinding(): void
    {
        Route::screen('bind/users/{user}', ModelRouteBindScreen::class)
            ->name('bind.implicit-binding')
            ->middleware(config('orchid.middleware.private'));

        $user = User::factory()->create();

        $this
            ->actingAs($this->createAdminUser())
            ->get(route('bind.implicit-binding', $user->id))
            ->assertOk()
            ->assertSeeHtml([
                'value="'.$user->id.'"',
                'value="'.e($user->email).'"',
            ]);
    }

    public function testImplicitBindingWhenAllowNull(): void
    {
        Route::screen('bind/users/{user?}', ModelRouteBindScreen::class)
            ->name('bind.implicit-binding')
            ->middleware(config('orchid.middleware.private'));

        $user = $this->createAdminUser();

        $this
            ->actingAs($user)
            ->get(route('bind.implicit-binding'))
            ->assertOk()
            ->assertSee('User ID')
            ->assertSee('User Name');
    }

    public function testCustomizingKey(): void
    {
        Route::screen('bind/users/{user:email}', ModelRouteBindScreen::class)
            ->name('bind.customizing-key')
            ->middleware(config('orchid.middleware.private'));

        $user = User::factory()->create();

        $this
            ->actingAs($this->createAdminUser())
            ->get(route('bind.customizing-key', $user->email))
            ->assertOk()
            ->assertSeeHtml([
                'value="'.$user->id.'"',
                'value="'.e($user->email).'"',
            ]);
    }

    public function testExplicitBinding(): void
    {
        Route::model('bind', User::class);

        Route::screen('bind/users/{bind}', ModelRouteParamBindScreen::class)
            ->name('bind.explicit-binding')
            ->middleware(config('orchid.middleware.private'));

        $user = User::factory()->create();

        $this
            ->actingAs($this->createAdminUser())
            ->get(route('bind.explicit-binding', $user->id))
            ->assertOk()
            ->assertSeeHtml([
                'value="'.$user->id.'"',
                'value="'.e($user->email).'"',
            ]);
    }

    public function testResolutionLogic(): void
    {
        Route::bind('user', fn ($value) => User::where('email', $value)->firstOrFail());

        Route::screen('bind/users/{user}', ModelRouteBindScreen::class)
            ->name('bind.resolution-logic')
            ->middleware(config('orchid.middleware.private'));

        $user = User::factory()->create();

        $this
            ->actingAs($this->createAdminUser())
            ->get(route('bind.resolution-logic', $user->email))
            ->assertOk()
            ->assertSeeHtml([
                'value="'.$user->id.'"',
                'value="'.e($user->email).'"',
            ]);
    }
}
