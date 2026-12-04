<?php

declare(strict_types=1);

namespace Orchid\Screen\Layouts;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Orchid\Screen\Concerns\HasCommandBar;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;
use Orchid\Support\Facades\Orchid;

/**
 * Class Modal.
 */
class Modal extends Layout
{
    use HasCommandBar;

    /**
     * Give wide tables or multi-column forms the most room of the available dialog sizes.
     */
    public const SIZE_XL = 'modal-xl';

    /**
     * Widen the dialog for forms that need more room than the default size.
     */
    public const SIZE_LG = 'modal-lg';

    /**
     * Compact modal for short focused tasks that need more room than SIZE_SM.
     */
    public const SIZE_COMPACT = 'modal-compact';

    /**
     * Narrow the dialog for short messages and confirmation prompts.
     */
    public const SIZE_SM = 'modal-sm';

    /**
     * Open a centered dialog for a task that needs the user's attention.
     */
    public const TYPE_CENTER = '';

    /**
     * Open the dialog against the right edge of the viewport.
     */
    public const TYPE_RIGHT = 'slide-right';

    /**
     * The modal window variation key,
     * for example, on the right, in the center.
     *
     * @var string
     */
    protected $type = self::TYPE_CENTER;

    /**
     * The size of the modal window,
     * for example, large or small.
     *
     * @var string
     */
    protected $size;

    /**
     * The name of the method to be called
     * for loading data when the modal is opened.
     *
     * @var string
     */
    protected $dataLoadingMethod;

    protected $template = 'orchid::layouts.modal';

    /**
     * Modal constructor.
     *
     * @param array<Layout|string|array<Layout|string>> $layouts
     */
    public function __construct(string $key, array $layouts = [])
    {
        $this->variables = [
            'apply'              => __('Apply'),
            'close'              => __('Close'),
            'size'               => '',
            'type'               => self::TYPE_CENTER,
            'key'                => $key,
            'title'              => $key,
            'turbo'              => true,
            'commandBar'         => [],
            'withoutApplyButton' => false,
            'withoutCloseButton' => false,
            'scrollable'         => false,
            'open'               => false,
            'method'             => null,
            'staticBackdrop'     => false,
        ];

        $this->layouts = $layouts;
    }

    public function getSlug(): string
    {
        return $this->variables['key'];
    }

    /**
     * @return mixed
     */
    public function build(Repository $repository)
    {
        $this->variables = array_merge($this->variables, [
            'deferredRoute'  => route('orchid.async'),
            'deferrerParams' => $this->getDeferrerDataLoadingParameters(),
        ]);

        return $this->buildAsDeep($repository);
    }

    /**
     * Set the text button for apply action.
     */
    public function applyButton(string $text): self
    {
        $this->variables['apply'] = $text;

        return $this;
    }

    /**
     * Whether to disable the applied button or not.
     */
    public function withoutApplyButton(bool $withoutApplyButton = true): self
    {
        $this->variables['withoutApplyButton'] = $withoutApplyButton;

        return $this;
    }

    /**
     * Whether to disable the close button or not.
     */
    public function withoutCloseButton(bool $withoutCloseButton = true): self
    {
        $this->variables['withoutCloseButton'] = $withoutCloseButton;

        return $this;
    }

    /**
     * Set the text button for cancel action.
     */
    public function closeButton(string $text): self
    {
        $this->variables['close'] = $text;

        return $this;
    }

    /**
     * Set CSS class for size modal.
     */
    public function size(string $class): self
    {
        $this->variables['size'] = $class;

        return $this;
    }

    /**
     * Keep the modal header and footer visible while its body scrolls.
     */
    public function scrollable(bool $scrollable = true): self
    {
        $this->variables['scrollable'] = $scrollable;

        return $this;
    }

    /**
     * Set CSS class for type modal.
     */
    public function type(string $class): self
    {
        $this->variables['type'] = $class;

        return $this;
    }

    /**
     * Set title for header modal.
     */
    public function title(string $title): self
    {
        $this->variables['title'] = $title;

        return $this;
    }

    /**
     * @return static
     */
    public function rawClick(bool $status = false): self
    {
        $this->variables['turbo'] = $status;

        return $this;
    }

    /**
     * @return $this
     */
    public function open(bool $status = true): self
    {
        $this->variables['open'] = $status;

        return $this;
    }

    /**
     * @return $this
     */
    public function method(string $method): self
    {
        $this->variables['method'] = url()->current().'/'.$method;

        return $this;
    }

    /**
     * @return $this
     */
    public function staticBackdrop(bool $status = true): self
    {
        $this->variables['staticBackdrop'] = $status;

        return $this;
    }

    /**
     * This method is an alias for the `deferred` method with the `async` prefix.
     *
     * If the provided method name does not start with the `async` prefix, it will be automatically added.
     * Then the `deferred` method is called with the processed method name.
     *
     * @param string $method The name of the method to be called asynchronously.
     *
     * @return $this Returns the current instance of the object for method chaining.
     */
    public function async(string $method): self
    {
        // If the method name does not start with 'async', prepend the 'async' prefix.
        if (! Str::startsWith($method, 'async')) {
            $method = Str::start(Str::ucfirst($method), 'async');
        }

        return $this->deferred($method);
    }

    /**
     * This method sets the method to be called in a deferred manner.
     *
     * @param string $method The name of the method to be called later when needed.
     *
     * @return $this Returns the current instance of the object for method chaining.
     */
    public function deferred(string $method): self
    {
        $this->dataLoadingMethod = $method;

        return $this;
    }

    /**
     * Return the deferrer parameters for loading data from the browser.
     *
     * @return array<string, string>
     */
    protected function getDeferrerDataLoadingParameters(): array
    {
        $screen = Orchid::getCurrentScreen();

        if (! $screen) {
            return [];
        }

        if (empty($this->dataLoadingMethod)) {
            return [];
        }

        return [
            '_screen'   => Crypt::encryptString($screen::class),
            '_call'     => $this->dataLoadingMethod,
            '_template' => $this->getSlug(),
        ];
    }
}
