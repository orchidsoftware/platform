<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Layouts;

use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\LayoutFactory;
use Orchid\Screen\Layouts\Selection;
use Orchid\Screen\Repository;
use Orchid\Tests\App\Filters\HiddenFilter;
use Orchid\Tests\App\Filters\NameFilter;
use Orchid\Tests\App\Filters\WithoutDisplayFilter;
use Orchid\Tests\App\Layouts\GroupNameAndEmail;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;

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

    /** @param view-string $template */
    #[TestWith([Selection::TEMPLATE_DROP_DOWN])]
    #[TestWith([Selection::TEMPLATE_LINE])]
    public function testSelectionRendersOnlyVisibleFields(string $template): void
    {
        $filter = new class extends NameFilter
        {
            public function display(): array
            {
                return [
                    Input::make('name')->canSee(false),
                    Input::make('city'),
                ];
            }
        };

        $layout = LayoutFactory::selection([$filter]);
        $layout->template = $template;

        $html = (string) $layout->build(new Repository);

        $this->assertStringNotContainsString('name="name"', $html);
        $this->assertStringContainsString('name="city"', $html);
    }

    public function testActiveFilterCanStillBeResetWhenItsOnlyFieldIsHidden(): void
    {
        request()->replace(['name' => 'Alexandr', 'sort' => '-email']);

        $filter = new class extends NameFilter
        {
            public function display(): array
            {
                return [Input::make('name')->canSee(false)];
            }
        };

        $html = (string) LayoutFactory::selection([$filter])->build(new Repository);

        $this->assertStringNotContainsString('name="name"', $html);
        $this->assertStringContainsString('href="'.request()->url().'?sort=-email"', $html);
    }

    public function testCheckingVisibilityDoesNotConsumeTheFieldGenerator(): void
    {
        $filter = new class extends WithoutDisplayFilter
        {
            /** @var \Generator<int, Input>|null */
            private ?\Generator $fields = null;

            public function parameters(): array
            {
                return ['name'];
            }

            public function display(): iterable
            {
                return $this->fields ??= $this->inputs();
            }

            /** @return \Generator<int, Input> */
            private function inputs(): \Generator
            {
                yield Input::make('name');
            }
        };

        $html = (string) LayoutFactory::selection([$filter])->build(new Repository);

        $this->assertStringContainsString('name="name"', $html);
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
