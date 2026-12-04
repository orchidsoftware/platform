<?php

declare(strict_types=1);

namespace Orchid\Support\Testing;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

class DynamicTestScreen
{
    /**
     * @var MakesHttpRequestsWrapper Wrapper for HTTP requests
     */
    protected MakesHttpRequestsWrapper $http;

    /**
     * Name of the route
     */
    protected string $name;

    /**
     * Route parameters
     *
     * @var array<array-key, mixed>
     */
    protected array $parameters = [];

    /**
     * Session data
     *
     * @var array<string, mixed>
     */
    protected array $session = [];

    /**
     * Indicates whether redirects should be followed.
     */
    protected bool $followRedirects = true;

    /**
     * Create a new DynamicTestScreen instance.
     *
     * @param string|null $name Route name
     */
    public function __construct(?string $name = null)
    {
        $this->http = app(MakesHttpRequestsWrapper::class);
        $this->name = $name ?? Str::uuid()->toString();
    }

    /**
     * Register a dynamic screen
     *
     * @param string               $screen     Screen name
     * @param string|null          $route      Route name
     * @param array<string>|string $middleware Middleware to be used
     */
    public function register(
        string $screen,
        ?string $route = null,
        array|string $middleware = 'web'
    ): DynamicTestScreen {
        Route::screen('/_test/'.($route ?? $this->name), $screen)
            ->middleware($middleware)
            ->name($this->name);

        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();

        return $this;
    }

    /**
     * Set route parameters
     *
     * @param array<array-key, mixed> $parameters Route parameters
     *
     * @return $this
     */
    public function parameters(array $parameters = []): self
    {
        $this->parameters = $parameters;

        return $this;
    }

    /**
     * Set session data
     *
     * @param array<string, mixed> $data Session data
     */
    public function session(array $data): DynamicTestScreen
    {
        $this->session = $data;

        return $this;
    }

    /**
     * Get the test response for the screen.
     *
     * @param array<string, string> $headers Headers to be used
     *
     * @return TestResponse<Response>
     */
    public function display(array $headers = []): TestResponse
    {
        return $this->http
            ->when($this->followRedirects, fn ($http) => $http->followingRedirects())
            ->withSession($this->session)
            ->get($this->route(), $headers);
    }

    /**
     * Call the specified screen method
     *
     * @param string                  $method     Method to call
     * @param array<array-key, mixed> $parameters Parameters to be used
     * @param array<string, string>   $headers    Headers to be used
     *
     * @return TestResponse<Response>
     */
    public function method(
        string $method,
        array $parameters = [],
        array $headers = []
    ): TestResponse {
        $route = $this->route(array_merge(
            $this->parameters,
            ['method' => $method]
        ));

        $this->from($route);

        return $this->http
            ->when($this->followRedirects, fn ($http) => $http->followingRedirects())
            ->withSession($this->session)
            ->post($route, $parameters, $headers);
    }

    /**
     * Call the specified screen method using alias
     *
     * @param array<array-key, mixed> $parameters
     * @param array<string, string>   $headers
     *
     * @return TestResponse<Response>
     */
    public function call(string $method, array $parameters = [], array $headers = []): TestResponse
    {
        return $this->method($method, $parameters, $headers);
    }

    /**
     * Get the route URL
     *
     * @param array<array-key, mixed>|null $parameters
     */
    protected function route(?array $parameters = null): string
    {
        return route($this->name, $parameters ?? $this->parameters);
    }

    /**
     * Set the currently logged-in user for the application.
     *
     * @param UserContract $user  User to act as
     * @param string|null  $guard Guard name
     */
    public function actingAs(UserContract $user, $guard = null): self
    {
        $this->be($user, $guard);

        return $this;
    }

    /**
     * Set the currently logged-in user for the application.
     *
     * @param UserContract $user  User to act as
     * @param string|null  $guard Guard name
     */
    public function be(UserContract $user, ?string $guard = null): self
    {
        $this->http->be($user, $guard);

        return $this;
    }

    /**
     * Dynamically pass all other methods to Http calls
     *
     * @param string $name      Name of the method to call
     * @param mixed  $arguments Arguments to be passed
     *
     * @return $this
     */
    public function __call(string $name, mixed $arguments)
    {
        $this->http->$name($arguments);

        return $this;
    }

    /**
     * Set the URL of the previous request.
     *
     * @param string $url URL of the previous request
     */
    public function from(string $url): self
    {
        /** @var SessionManager $session */
        $session = $this->http->getApplication()->get('session');

        $session->setPreviousUrl($url);

        return $this;
    }

    /**
     * Automatically follow any redirects returned from the response.
     *
     * @return $this
     */
    public function followingRedirects(): self
    {
        $this->followRedirects = true;

        return $this;
    }

    /**
     * Disable automatic following of redirects returned from the response.
     *
     * @return $this
     */
    public function withoutFollowingRedirects(): self
    {
        $this->followRedirects = false;

        return $this;
    }
}
