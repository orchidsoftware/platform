<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\Platform;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Orchid\Screen\Screen;
use Orchid\Tests\App\Screens\ModelRouteBindScreen;
use Orchid\Tests\TestFeatureCase;

class ScreenTest extends TestFeatureCase
{
    public function testRedirectForManyParams(): void
    {
        $this
            ->actingAs($this->createAdminUser())
            ->get(route('orchid.main', [
                'method' => 'any',
            ]))
            ->assertSuccessful();
    }

    public function testMissingScreenModelPreservesTheCurrentRouteAction(): void
    {
        $route = Route::screen('screen/users/{user}', ModelRouteBindScreen::class);
        $request = Request::create('/screen/users/999');
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);
        $original = $route->getAction();

        $this->expectException(ModelNotFoundException::class);

        try {
            Screen::prepareForExecuteMethod(ModelRouteBindScreen::class.'@query');
        } finally {
            $this->assertSame($original, $route->getAction());
        }
    }
}
