<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Orchid\Support\Names;
use Orchid\Tests\TestUnitCase;

class NamesTest extends TestUnitCase
{
    public function testNamesForPageClass(): void
    {
        $this->setRouteName('empty');

        $this->assertSame('page-empty', Names::getPageNameClass());
    }

    public function testNamesSeparateForPageClass(): void
    {
        $this->setRouteName('orchid.empty');

        $this->assertSame('page-orchid-empty', Names::getPageNameClass());
    }

    public function testNamesSlugForPageClass(): void
    {
        $this->setRouteName('platform empty');

        $this->assertSame('page-platform-empty', Names::getPageNameClass());
    }

    protected function setRouteName(string $name): void
    {
        Route::get($name, function (): void {})->name($name);

        $request = tap(new Request, function (Request $request) use ($name): void {
            $request->server->set('REQUEST_URI', \route($name));
        });

        Route::dispatchToRoute($request);
    }
}
