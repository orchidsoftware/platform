<?php

declare(strict_types=1);

namespace Orchid\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Class Turbo.
 *
 * @see https://turbo.hotwire.dev
 */
class Turbo
{
    /**
     * Sending the header Content-Type: text/vnd.turbo-stream.html
     * followed by one or more <turbo-stream> elements in the response body.
     * This lets you update multiple parts of the page without navigating
     *
     * @see https://turbo.hotwire.dev/handbook/streams
     */
    public const TURBO_STREAM_FORMAT = 'text/vnd.turbo-stream.html';

    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! $this->turboVisit($request)) {
            return $response;
        }

        if (! $response instanceof RedirectResponse) {
            return $response;
        }

        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        // Turbo follows form redirects with a GET when the status is 303.
        return $response
            ->setStatusCode(303)
            ->setTargetUrl($response->getTargetUrl());
    }

    /**
     * @param Request $request
     *
     * @return bool
     */
    private function turboVisit($request)
    {
        return Str::contains($request->header('Accept', ''), self::TURBO_STREAM_FORMAT);
    }
}
