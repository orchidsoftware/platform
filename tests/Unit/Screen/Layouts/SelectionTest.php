<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Layouts;

use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\LayoutFactory;
use Orchid\Screen\Repository;
use Orchid\Tests\App\Filters\HiddenFilter;
use Orchid\Tests\App\Filters\WithoutDisplayFilter;
use Orchid\Tests\App\Layouts\GroupNameAndEmail;
use Orchid\Tests\TestUnitCase;

class SelectionTest extends TestUnitCase
{
    public function testNoDisplayOnlyHiddenFilter(): void
    {
        $layout = LayoutFactory::selection([
            HiddenFilter::class,
        ]);

        $html = $layout->build(new Repository);

        $this->assertNull($html);
    }

    public function testSelectionWithConditionallyGeneratedFilterFields(): void
    {
        $filter = new class extends WithoutDisplayFilter
        {
            public $parameters = [];

            /** @return iterable<Input> */
            public function display(): iterable
            {
                if ($this->request->has('advanced')) {
                    yield Input::make('keyword');
                }
            }
        };

        $layout = LayoutFactory::selection([$filter]);

        $this->assertNull($layout->build(new Repository));

        request()->merge(['advanced' => 'yes']);

        $this->assertStringContainsString('name="keyword"', (string) $layout->build(new Repository));
    }

    public function testDisplayFilters(): void
    {
        $layout = new GroupNameAndEmail;

        // Test with empty request
        $html = (string) $layout->build(new Repository);

        collect($layout->filters())
            ->map(fn (string $filter) => resolve($filter))->each(function (Filter $filter) use ($html) {
                $this->assertStringContainsString($filter->render(), $html);
            });

        // Test with parameterized request
        request()->merge([
            'name'  => 'John Snow',
            'email' => 'john@bastard.com',
        ]);

        $htmlParameterized = (string) $layout->build(new Repository);

        collect($layout->filters())
            ->map(fn (string $filter) => resolve($filter))->each(function (Filter $filter) use ($html, $htmlParameterized) {
                $render = $filter->render();
                $this->assertStringContainsString($render, $htmlParameterized);
                $this->assertStringNotContainsString($render, $html);
            });
    }
}
