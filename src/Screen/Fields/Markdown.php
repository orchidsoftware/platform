<?php

declare(strict_types=1);

namespace Orchid\Screen\Fields;

use Illuminate\Support\Collection;
use Orchid\Screen\Field;

/**
 * Class Markdown.
 *
 * @method $this accesskey($value = true)
 * @method $this autofocus($value = true)
 * @method $this disabled($value = true)
 * @method $this form($value = true)
 * @method $this maxlength($value = true)
 * @method $this name(string $value = null)
 * @method $this placeholder(string $value = null)
 * @method $this readonly($value = true)
 * @method $this required(bool $value = true)
 * @method $this rows($value = true)
 * @method $this tabindex($value = true)
 * @method $this value($value = true)
 * @method $this help(string $value = null)
 * @method $this popover(string $value = null)
 * @method $this title(string $value = null)
 *
 * @extends Field<array{toolbar?: iterable<array-key, string|array<string>>|string|null, ...<string, mixed>}>
 */
class Markdown extends Field
{
    /**
     * The field attribute containing the toolbar button groups.
     */
    private const string TOOLBAR_ATTRIBUTE = 'toolbar';

    /**
     * Toolbar identifier for the level one heading control.
     */
    public const H1 = 'h1';

    /**
     * Toolbar identifier for the level two heading control.
     */
    public const H2 = 'h2';

    /**
     * Toolbar identifier for the level three heading control.
     */
    public const H3 = 'h3';

    /**
     * Toolbar identifier for the level four heading control.
     */
    public const H4 = 'h4';

    /**
     * Toolbar identifier for the level five heading control.
     */
    public const H5 = 'h5';

    /**
     * Toolbar identifier for the bold control.
     */
    public const BOLD = 'bold';

    /**
     * Toolbar identifier for the italic control.
     */
    public const ITALIC = 'italic';

    /**
     * Toolbar identifier for the link control.
     */
    public const LINK = 'link';

    /**
     * Toolbar identifier for the quote control.
     */
    public const QUOTE = 'quote';

    /**
     * Toolbar identifier for the code block control.
     */
    public const CODE = 'code';

    /**
     * Toolbar identifier for the list control.
     */
    public const LIST = 'list';

    /**
     * Toolbar identifier for the ordered list control.
     */
    public const ORDERED_LIST = 'orderedList';

    /**
     * Toolbar identifier for the upload control.
     */
    public const UPLOAD = 'upload';

    /**
     * Default set of controls available in the editor toolbar.
     */
    public const DEFAULT_TOOLBAR = [
        [self::H2, self::H3, self::H4],
        [self::BOLD, self::ITALIC],
        [self::LINK, self::QUOTE, self::CODE],
        [self::LIST, self::ORDERED_LIST],
        [self::UPLOAD],
    ];

    protected $view = 'orchid::fields.markdown';

    /**
     * Default attributes value.
     */
    protected $attributes = [
        'class'                 => 'form-control',
        'value'                 => null,
        'rows'                  => 8,
        self::TOOLBAR_ATTRIBUTE => self::DEFAULT_TOOLBAR,
    ];

    /**
     * Attributes available for a particular tag.
     */
    protected $inlineAttributes = [
        'accesskey',
        'autofocus',
        'disabled',
        'form',
        'maxlength',
        'name',
        'placeholder',
        'readonly',
        'required',
        'rows',
        'tabindex',
    ];

    /**
     * Markdown constructor.
     */
    public function __construct()
    {
        $this->addBeforeRender(function () {
            $this->set('toolbarGroups', $this->prepareToolbarGroups());
        });
    }

    /**
     * Hides the editor toolbar.
     */
    public function withoutToolbar(): self
    {
        return $this->set(self::TOOLBAR_ATTRIBUTE, []);
    }

    /**
     * Defines the buttons and visual groups displayed in the editor toolbar.
     *
     * @param array<string|array<string>> $groups
     */
    public function toolbar(array $groups): self
    {
        return $this->set(self::TOOLBAR_ATTRIBUTE, $groups);
    }

    /**
     * Prepares toolbar groups for rendering.
     *
     * @return list<list<array{string, string, string}>>
     */
    protected function prepareToolbarGroups(): array
    {
        $toolbar = collect($this->get(self::TOOLBAR_ATTRIBUTE));

        /** @var Collection<array-key, array<string>|string> $groups */
        $groups = $toolbar->contains(fn ($buttons) => is_array($buttons))
            ? $toolbar
            : collect([$toolbar->all()]);

        $buttons = collect($this->toolbarButtons());

        // @phpstan-ignore return.type (values() reindexes the groups and their buttons.)
        return $groups
            ->map(fn ($group) => $buttons->only($group)->values()->all())
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Returns supported toolbar buttons.
     *
     * @return array<string, array{string, string, string}>
     */
    protected function toolbarButtons(): array
    {
        return [
            self::H1           => ['H1', 'headingOne', 'bs.type-h1'],
            self::H2           => ['H2', 'headingTwo', 'bs.type-h2'],
            self::H3           => ['H3', 'headingThree', 'bs.type-h3'],
            self::H4           => ['H4', 'headingFour', 'bs.type-h4'],
            self::H5           => ['H5', 'headingFive', 'bs.type-h5'],
            self::BOLD         => [__('Bold'), 'bold', 'bs.type-bold'],
            self::ITALIC       => [__('Italic'), 'italic', 'bs.type-italic'],
            self::LINK         => [__('Link'), 'link', 'bs.link-45deg'],
            self::QUOTE        => [__('Quote'), 'quote', 'bs.quote'],
            self::CODE         => [__('Code'), 'code', 'bs.code-slash'],
            self::LIST         => [__('List'), 'list', 'bs.list-ul'],
            self::ORDERED_LIST => [__('Numbered list'), 'orderedList', 'bs.list-ol'],
            self::UPLOAD       => [__('Upload file'), 'showDialogUpload', 'bs.cloud-arrow-up'],
        ];
    }
}
