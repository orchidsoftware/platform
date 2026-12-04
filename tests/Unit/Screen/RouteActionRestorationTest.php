<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen;

use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\BackedEnumCaseNotFoundException;
use Illuminate\Routing\Route;
use Orchid\Screen\Screen;
use Orchid\Tests\TestUnitCase;

enum RouteActionStatus: string
{
    case Valid = 'valid';
}

class RouteActionTarget
{
    public function original(): void {}

    public function status(RouteActionStatus $status): void {}
}

class RouteActionRestorationTest extends TestUnitCase
{
    public function testRestoresOriginalActionWhenImplicitBindingThrows(): void
    {
        $route = $this->makeRoute('/probe/invalid');
        $originalAction = $route->getAction();

        try {
            Screen::prepareForExecuteMethod(RouteActionTarget::class.'@status');
            self::fail('Expected the invalid enum route parameter to throw.');
        } catch (BackedEnumCaseNotFoundException) {
            self::assertSame($originalAction, $route->getAction());
        }
    }

    public function testRestoresOriginalActionAfterSuccessfulImplicitBinding(): void
    {
        $route = $this->makeRoute('/probe/valid');
        $originalAction = $route->getAction();

        $parameters = Screen::prepareForExecuteMethod(RouteActionTarget::class.'@status');

        self::assertSame(RouteActionStatus::Valid, $parameters['status']);
        self::assertSame($originalAction, $route->getAction());
    }

    public function testQueryParameterStillTakesPrecedenceAndRemainsBound(): void
    {
        $route = $this->makeRoute('/probe/invalid?status=valid');

        $parameters = Screen::prepareForExecuteMethod(RouteActionTarget::class.'@status');

        self::assertSame(RouteActionStatus::Valid, $parameters['status']);
        self::assertSame(RouteActionStatus::Valid, $route->parameter('status'));
    }

    private function makeRoute(string $path): Route
    {
        $request = Request::create($path);
        $this->app->instance('request', $request);

        $route = $this->app['router']->newRoute(['GET'], '/probe/{status}', [
            'uses' => RouteActionTarget::class.'@original',
        ]);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        return $route;
    }
}
