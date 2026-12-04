<?php

declare(strict_types=1);

namespace Orchid\Screen;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Orchid\Platform\Http\Controllers\Controller;
use Orchid\Screen\Concerns\HasCommandBar;
use Orchid\Screen\Concerns\HasFillablePublicProperties;
use Orchid\Screen\Concerns\InteractsWithEncryptedState;
use Orchid\Screen\Concerns\ModelStateRetrievable;
use Orchid\Screen\Layouts\Listener;
use Orchid\Screen\Layouts\Modal;
use Orchid\Support\Facades\Orchid;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * Class Screen.
 *
 * This is the main class for creating screens in the Orchid. A screen is a web page
 * that displays content and allows for user interaction.
 */
abstract class Screen extends Controller
{
    use HasCommandBar,
        HasFillablePublicProperties,
        InteractsWithEncryptedState,
        ModelStateRetrievable;

    private ?string $asyncLayoutSlug = null;

    /**
     * @param mixed ...$arguments
     *
     * @throws BindingResolutionException
     * @throws \ReflectionException
     *
     * @return mixed
     *
     * @see static::handle()
     */
    public function __invoke(Request $request, ...$arguments)
    {
        return $this->handle($request, ...$arguments);
    }

    /**
     * The base view that will be rendered.
     *
     * @phpstan-return view-string
     */
    public function screenBaseView(): string
    {
        return 'orchid::layouts.base';
    }

    /**
     * The name of the screen to be displayed in the header.
     */
    public function name(): ?string
    {
        return $this->name ?? null;
    }

    /**
     * A description of the screen to be displayed in the header.
     */
    public function description(): ?string
    {
        return $this->description ?? null;
    }

    /**
     * The permissions required to access this screen.
     *
     * @return iterable<string>|null
     */
    public function permission(): ?iterable
    {
        return isset($this->permission)
            ? Arr::wrap($this->permission)
            : null;
    }

    /**
     * The layout for this screen, consisting of a collection of views.
     *
     * @return iterable<Layout|string>
     */
    abstract public function layout(): iterable;

    /**
     * Builds the screen using the given data repository.
     *
     *
     * @return View
     */
    public function build(Repository $repository)
    {
        $layouts = $this->layout();

        if ($this->asyncLayoutSlug !== null) {
            $layouts = iterator_to_array($layouts, preserve_keys: false);
            $modals = array_filter(
                $layouts,
                fn ($layout) => $layout instanceof Modal && $layout->getSlug() === $this->asyncLayoutSlug,
            );

            $layouts = $modals === [] ? $layouts : $modals;
        }

        return LayoutFactory::blank([$layouts])->build($repository);
    }

    /**
     * Builds the screen asynchronously using the given method and template slug.
     *
     * @throws BindingResolutionException
     * @throws \ReflectionException
     *
     * @return Response
     */
    public function asyncBuild(string $method, string $slug)
    {
        Orchid::setCurrentScreen($this, true);

        abort_unless(
            static::getAvailableMethods()->contains($method),
            Response::HTTP_BAD_REQUEST,
            "Async method '{$method}' is unavailable."
        );

        abort_unless($this->checkAccess(request()), static::unaccessed());

        $state = $this->extractState();
        $this->fillPublicProperty($state);

        $parameters = request()->collect()->merge([
            'state'   => $state,
        ])->all();

        $repository = $this->callMethod($method, $parameters);

        if (is_array($repository)) {
            $repository = new Repository(array_merge($state->all(), $repository));
        }

        $previousSlug = $this->asyncLayoutSlug;
        $this->asyncLayoutSlug = $slug;

        try {
            $view = $this->view($repository)->fragments([$slug, 'screen-state']);
        } finally {
            $this->asyncLayoutSlug = $previousSlug;
        }

        return response($view)
            ->header('Content-Type', 'text/vnd.turbo-stream.html');
    }

    /**
     * Builds the screen asynchronously using listeners
     *
     * @throws BindingResolutionException
     * @throws \ReflectionException
     */
    public function asyncPartialLayout(Listener $layout, Request $request): Response
    {
        Orchid::setCurrentScreen($this, true);

        abort_unless($this->checkAccess(request()), static::unaccessed());

        $state = $this->extractState();
        $this->fillPublicProperty($state);

        $repository = $layout->handle($state, $request);

        $view = $layout->build($repository).view('orchid::partials.state', [
            'state' => $this->serializableState(),
        ]);

        return response($view)
            ->header('Content-Type', 'text/vnd.turbo-stream.html');
    }

    /**
     * Render with a supplied repository or build one by running the screen query.
     *
     * @param array<array-key, mixed>|Repository $httpQueryArguments
     *
     * @throws \Throwable
     *
     * @return \Illuminate\View\View
     */
    public function view(array|Repository $httpQueryArguments = [])
    {
        $repository = $httpQueryArguments instanceof Repository
            ? $httpQueryArguments
            : $this->buildQueryRepository($httpQueryArguments);

        return view($this->screenBaseView(), [
            'name'                    => $this->name(),
            'description'             => $this->description(),
            'commandBar'              => $this->buildCommandBar($repository),
            'layouts'                 => $this->build($repository),
            'formValidateMessage'     => $this->formValidateMessage(),
            'needPreventsAbandonment' => $this->needPreventsAbandonment(),
            'state'                   => $this->serializableState(),
            'controller'              => $this->frontendController(),
        ]);
    }

    /**
     * @param array<array-key, mixed> $httpQueryArguments
     *
     * @throws BindingResolutionException
     * @throws \ReflectionException
     */
    protected function buildQueryRepository(array $httpQueryArguments = []): Repository
    {
        $query = $this->callMethod('query', $httpQueryArguments);

        return tap(
            new Repository($query),
            fn (Repository $repository) => $this->fillPublicProperty($repository)
        );
    }

    /**
     * Response or HTTP code that will be returned if user does not have access to the screen.
     *
     * @return int | \Symfony\Component\HttpFoundation\Response
     */
    public static function unaccessed()
    {
        return Response::HTTP_FORBIDDEN;
    }

    /**
     * Restore state and authorize the request before dispatching the screen method.
     *
     * @param mixed ...$arguments
     *
     * @throws BindingResolutionException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \ReflectionException
     *
     * @return RedirectResponse|mixed
     */
    public function handle(Request $request, ...$arguments)
    {
        Orchid::setCurrentScreen($this);

        $method = $request->route()->parameter('method', 'view');

        if (! $request->isMethodSafe()) {
            $method = Arr::last($request->route()->parameters(), null, 'view');
        }

        $state = $this->extractState();
        $this->fillPublicProperty($state);

        // Deny access without rights
        abort_unless($this->checkAccess($request), static::unaccessed());

        // Redirect for correct residual behavior
        if ($request->isMethodSafe() && $method !== 'view') {
            return redirect()->action([static::class], $request->all());
        }

        return $this->callMethod($method, $arguments) ?? $this->backWithCurrentState();
    }

    /**
     * Determine if the user is authorized and has the required rights to complete this request.
     */
    protected function checkAccess(Request $request): bool
    {
        $user = $request->user();

        if ($user === null) {
            return true;
        }

        return $user->hasAnyAccess($this->permission());
    }

    /**
     * This method returns a localized string message indicating that the user should check the entered data,
     * and that it may be necessary to specify the data in other languages.
     */
    public function formValidateMessage(): string
    {
        return __('Unable to start action. Please check your input and try again.');
    }

    /**
     * The boolean value returned is true, indicating that the form is preventing abandonment.
     */
    public function needPreventsAbandonment(): bool
    {
        return config('orchid.prevents_abandonment', true);
    }

    /**
     * Calls the specified method with the given parameters.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @throws \ReflectionException
     * @throws BindingResolutionException
     *
     * @return mixed
     */
    private function callMethod(string $method, array $parameters = [])
    {
        $uses = static::class.'@'.$method;

        $preparedParameters = self::prepareForExecuteMethod($uses);

        return App::call($uses, $preparedParameters ?? $parameters);
    }

    /**
     * Prepare the method execution by binding route parameters and substituting implicit bindings.
     *
     * @return array<string, mixed>|null
     */
    public static function prepareForExecuteMethod(string $uses): ?array
    {
        $route = request()->route();

        if ($route === null) {
            return null;
        }

        collect(request()->query())->each(function ($value, string $key) use ($route) {
            $route->setParameter($key, $value);
        });

        $original = $route->action['uses'];

        $route = $route->uses($uses);

        Route::substituteImplicitBindings($route);

        $parameters = $route->parameters();

        $route->uses($original);

        return $parameters;
    }

    /**
     * Get can transfer to the screen only
     * user-created methods available in it.
     *
     * @return Collection<int, array-key>
     */
    public static function getAvailableMethods(): Collection
    {
        $class = (new \ReflectionClass(static::class))
            ->getMethods(\ReflectionMethod::IS_PUBLIC);

        return collect($class)
            ->mapWithKeys(fn (\ReflectionMethod $method) => [$method->name => $method])
            ->except(get_class_methods(Screen::class))
            ->except(['query'])
            /*
             * Route filtering requires at least one element to be present.
             * We set __invoke by default, since it must be public.
             */
            ->whenEmpty(fn () => collect(['__invoke']))
            ->keys();
    }

    /**
     * Return to the previous state with the current object properties.
     */
    private function backWithCurrentState(): RedirectResponse
    {
        $properties = collect((new \ReflectionClass(static::class))
            ->getProperties(\ReflectionProperty::IS_PUBLIC))
            ->map(fn (\ReflectionProperty $property) => $property->getName())
            ->toArray();

        $currentState = collect(get_object_vars($this))
            ->only($properties);

        if ($currentState->isEmpty()) {
            return back();
        }

        return back()->with('_state', $this->serializableState());
    }

    /**
     * @deprecated
     *
     * @param array<string, mixed> $data
     */
    public function backWith(array $data): RedirectResponse
    {
        $this->fillPublicProperty(new Repository($data));

        return back()->with('_state', $this->serializableState());
    }

    /**
     * Returns the name of the base Stimulus controller for the frontend.
     *
     * This method is used to determine the base Stimulus controller that will be
     * utilized on the frontend of the application. The controller manages the
     * behavior of UI elements, interacting with other components via Hotwire.
     *
     * @return string The name of the base controller.
     */
    public function frontendController(): string
    {
        return 'base';
    }
}
