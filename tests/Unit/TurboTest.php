<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Orchid\Platform\Http\Middleware\Turbo;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class TurboTest extends TestUnitCase
{
    public function testDoesntChangeResponseWhenNotTurboVisit(): void
    {
        $request = Request::create('/source');
        $request->headers->add([
            'Accept' => 'text/html;',
        ]);
        $response = new RedirectResponse('/destination');
        $next = fn () => $response;

        $result = (new Turbo)->handle($request, $next);

        $this->assertEquals($response->getTargetUrl(), $result->getTargetUrl());
        $this->assertEquals(302, $result->getStatusCode());
    }

    public function testHandlesRedirectResponses(): void
    {
        $request = Request::create('/source');
        $request->headers->add([
            'Accept' => sprintf('%s, text/html, application/xhtml+xml', Turbo::TURBO_STREAM_FORMAT),
        ]);
        $response = new RedirectResponse('/destination');
        $next = fn () => $response;

        $result = (new Turbo)->handle($request, $next);

        $this->assertEquals($response->getTargetUrl(), $result->getTargetUrl());
        $this->assertEquals(303, $result->getStatusCode());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTurboLeavesTheGlobalStatusUntouched(): void
    {
        http_response_code(200);
        $request = Request::create('/source');
        $request->headers->set('Accept', Turbo::TURBO_STREAM_FORMAT);
        $response = new Response('Invalid input', 422);

        $result = (new Turbo)->handle($request, fn () => $response);

        $this->assertSame(422, $result->getStatusCode());
        $this->assertSame(200, http_response_code());
    }
}
