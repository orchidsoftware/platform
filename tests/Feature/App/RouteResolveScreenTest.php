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
        $this->registerPrivateScreen('bind/users/{user}', ModelRouteBindScreen::class, 'bind.implicit-binding');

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
        $this->registerPrivateScreen('bind/users/{user?}', ModelRouteBindScreen::class, 'bind.implicit-binding');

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
        $this->registerPrivateScreen('bind/users/{user:email}', ModelRouteBindScreen::class, 'bind.customizing-key');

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

        $this->registerPrivateScreen('bind/users/{bind}', ModelRouteParamBindScreen::class, 'bind.explicit-binding');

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

        $this->registerPrivateScreen('bind/users/{user}', ModelRouteBindScreen::class, 'bind.resolution-logic');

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

    private function registerPrivateScreen(string $uri, string $screen, string $name): void
    {
        $middleware = config('orchid.middleware.private');

        self::assertNotNull($middleware);

        Route::screen($uri, $screen)
            ->middleware($middleware)
            ->name($name);
    }
}
