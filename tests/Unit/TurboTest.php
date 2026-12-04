<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Orchid\Platform\Http\Middleware\Turbo;
use Orchid\Tests\TestUnitCase;
use Symfony\Component\Process\PhpProcess;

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

    public function testTurboLeavesTheGlobalStatusUntouched(): void
    {
        $process = new PhpProcess(<<<'PHP'
            <?php

            use Illuminate\Http\Request;
            use Illuminate\Http\Response;
            use Orchid\Platform\Http\Middleware\Turbo;

            require 'vendor/autoload.php';

            http_response_code(200);
            $request = Request::create('/source');
            $request->headers->set('Accept', Turbo::TURBO_STREAM_FORMAT);
            $response = (new Turbo)->handle($request, fn () => new Response('Invalid input', 422));

            echo json_encode([$response->getStatusCode(), http_response_code()]);
            PHP, dirname(__DIR__, 2), php: [PHP_BINARY, '-d', 'display_errors=stderr']);

        $this->assertSame([422, 200], json_decode($process->mustRun()->getOutput(), true, flags: JSON_THROW_ON_ERROR));
    }
}
