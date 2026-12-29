<?php

declare(strict_types=1);

namespace Orchid\Screen\Actions;

use Illuminate\Contracts\Routing\UrlRoutable;
use Orchid\Screen\Action;
use Orchid\Support\Facades\Orchid;

/**
 * Class Button.
 *
 * @method $this name(string $name = null)
 * @method $this modal(string $modalName = null)
 * @method $this icon(string $icon = null)
 * @method $this class(string $classes = null)
 * @method $this confirm(string $confirm = true)
 * @method $this action(string $url)
 * @method $this disabled(bool $disabled = true)
 */
class Button extends Action
{
    protected $view = 'orchid::actions.button';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'class'      => 'btn btn-link icon-link gap-2',
        'type'       => 'submit',
        'novalidate' => false,
        'method'     => null,
        'icon'       => null,
        'action'     => null,
        'confirm'    => null,
        'parameters' => [],
        'turbo'      => true,
        'form'       => 'post-form',
    ];

    /**
     * Attributes available for a particular tag.
     */
    protected $inlineAttributes = [
        'form',
        'formaction',
        'formenctype',
        'formmethod',
        'formnovalidate',
        'formtarget',
        'type',
        'autofocus',
        'disabled',
        'tabindex',
    ];

    /**
     * A set of attributes for the assignment
     * of which will automatically translate them.
     */
    protected $translations = [
        'name',
        'confirm',
    ];

    /**
     * Button constructor.
     */
    public function __construct()
    {
        $this->addBeforeRender(function (): void {
            if ($this->get('action') !== null) {
                return;
            }

            // correct URL for async request
            $url = Orchid::isPartialRequest()
                ? url()->previous()
                : url()->current();

            // Separate the query string so the method can be appended to the path (#2845).
            // Preserve the query parameters for filters.
            $path = strtok($url, '?');
            parse_str((string) parse_url($url, PHP_URL_QUERY), $previousQuery);

            $parameters = $this->get('parameters');
            $query = http_build_query(array_merge(
                $previousQuery,
                is_array($parameters) ? $parameters : (array) $parameters
            ));

            $action = rtrim("{$path}/{$this->get('method')}?{$query}", '/?');
            $this->set('action', $action);
        })->addBeforeRender(function (): void {
            $action = $this->get('action');

            if ($action !== null) {
                $this->set('formaction', $action);
            }
        });
    }

    /**
     * Skip browser form validation for this submit button.
     */
    public function novalidate(bool $novalidate = true): static
    {
        return $this->set('formnovalidate', $novalidate);
    }

    /**
     * Submit to a screen method. Model arguments use their route keys.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @return $this
     */
    public function method(string $name, array $parameters = []): static
    {
        return $this
            ->set('method', $name)
            ->when($parameters !== [], fn (): static => $this->parameters($parameters));
    }

    /**
     * Sets the parameters for the action.
     *
     *
     * @param array<array-key, mixed>|object $parameters
     *
     * @return $this
     */
    public function parameters(array|object $parameters): static
    {
        return $this->set('parameters', $this->prepareActionParameters($parameters));
    }

    /**
     * Normalizes parameters before setting them.
     *
     * @param array<array-key, mixed>|object $parameters
     *
     * @return array<array-key, mixed>|object
     */
    protected function prepareActionParameters(array|object $parameters): array|object
    {
        if (! is_array($parameters)) {
            return $parameters;
        }

        return collect($parameters)
            ->filter(fn ($value): bool => filled($value))
            ->map(fn ($value): mixed => $this->extractRouteKey($value))
            ->all();
    }

    /**
     * Extracts key from Eloquent model if applicable.
     */
    protected function extractRouteKey(mixed $value): mixed
    {
        return $value instanceof UrlRoutable ? $value->getRouteKey() : $value;
    }

    /**
     * Method download serves as an alias for the `rawClick` method.
     */
    public function download(bool $status = false): static
    {
        return $this->rawClick($status);
    }

    /**
     * @param string|\BackedEnum $name
     * @param mixed              $parameters
     * @param bool               $absolute
     */
    public function route($name, $parameters = [], $absolute = true): static
    {
        return $this->action(route($name, $parameters, $absolute));
    }
}
