<?php

namespace Orchid\Screen\Layouts;

use Orchid\Screen\Layout;
use Orchid\Screen\Repository;

/**
 * Class Split.
 *
 * Represents a layout that divides the available space into two sections with a fixed width ratio.
 *
 * @phpstan-consistent-constructor
 */
class Split extends Layout
{
    private const COLUMN_SPANS = [
        '20/80' => [2, 10],
        '30/70' => [3, 9],
        '40/60' => [4, 8],
        '50/50' => [6, 6],
        '60/40' => [8, 4],
        '70/30' => [9, 3],
        '80/20' => [10, 2],
    ];

    public static function make(array $layouts = []): static
    {
        return new static($layouts);
    }

    /**
     * The name of the template file that will be used to render this layout.
     *
     * @var string
     */
    protected $template = 'orchid::layouts.split';

    /**
     * An array of default variables that will be passed to the template.
     *
     * @var array<string, mixed>
     */
    protected $variables = [
        'columnSpans'    => self::COLUMN_SPANS['50/50'],
        'columnClass'    => ['col-md-6', 'col-md-6'],
        'reverseOnPhone' => false,
    ];

    /**
     * Split constructor.
     *
     * @param Layout[] $layouts The layouts that will be contained in this split layout.
     */
    public function __construct(array $layouts = [])
    {
        $this->layouts = $layouts;
    }

    /**
     * Builds the HTML representation of this layout.
     *
     * @param Repository $repository The repository instance.
     *
     * @return mixed The HTML representation of this layout.
     */
    public function build(Repository $repository)
    {
        return $this->buildAsDeep($repository);
    }

    /**
     * Sets the width ratio of the columns in this split layout.
     *
     * @param string $ratio The width ratio in the format 'X/Y'.
     *
     * @throws \InvalidArgumentException if the specified ratio is not valid.
     *
     * @return $this This instance of the Split class.
     */
    public function ratio(string $ratio): self
    {
        $spans = self::COLUMN_SPANS[$ratio] ?? null;

        if ($spans === null) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid ratio "%s". Allowed ratios: %s',
                $ratio,
                implode(', ', array_keys(self::COLUMN_SPANS))
            ));
        }

        $this->variables['columnSpans'] = $spans;
        // Published overrides of the Split view can still read the grid classes.
        $this->variables['columnClass'] = array_map(fn (int $span) => "col-md-{$span}", $spans);

        return $this;
    }

    /**
     * Reverses the order of the columns in this split layout on mobile devices.
     *
     * @return $this This instance of the Split class.
     */
    public function reverseOnPhone(): self
    {
        $this->variables['reverseOnPhone'] = true;

        return $this;
    }
}
