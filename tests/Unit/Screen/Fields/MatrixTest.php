<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Matrix;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

class MatrixTest extends TestFieldsUnitCase
{
    public function testColumns(): void
    {
        $matrix = Matrix::make('matrix')
            ->columns([
                'Attribute',
                'Value',
                'Units',
            ]);

        $view = self::minifyRenderField($matrix);

        $this->assertStringContainsString('Attribute', $view);
        $this->assertStringContainsString('Value', $view);
        $this->assertStringContainsString('Units', $view);
    }

    public function testColumnsAlias(): void
    {
        $matrix = Matrix::make('matrix')
            ->columns([
                'attribute' => 'Attr',
                'value'     => 'Values',
                'units'     => 'United',
            ]);

        $view = self::renderField($matrix);

        $this->assertStringContainsString('Values', $view);
        $this->assertStringContainsString('United', $view);
    }

    public function testColumnsValue(): void
    {
        $matrix = Matrix::make('matrix')
            ->columns([
                'attribute',
                'value',
                'units',
            ])
            ->value([
                [
                    'attribute' => 'color',
                    'value'     => '#ffffff',
                    'units'     => 'rgb',
                ],
            ]);

        $view = self::renderField($matrix);

        $this->assertStringContainsString('color', $view);
        $this->assertStringContainsString('#ffffff', $view);
        $this->assertStringContainsString('rgb', $view);
    }

    public function testColumnsField(): void
    {
        $matrix = Matrix::make('matrix')
            ->columns([
                'attribute',
                'value',
                'units',
            ])
            ->fields([
                'attribute' => Input::make(),
            ])
            ->value([
                [
                    'attribute' => 'color',
                    'value'     => '#ffffff',
                    'units'     => 'rgb',
                ],
            ]);

        $view = self::minifyRenderField($matrix);
        $input = self::minifyRenderField(
            Input::make('matrix[0][attribute]')
                ->value('color')
                ->id('matrix-field-matrix-0-attribute')
        );

        $this->assertStringContainsString($input, $view);
    }

    public function testValidationClassesStayWithTheInvalidCell(): void
    {
        Session::put('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'matrix.0.name' => ['Name is required.'],
        ])));

        $matrix = Matrix::make('matrix')
            ->columns(['name'])
            ->fields(['name' => Input::make()])
            ->value([['name' => ''], ['name' => 'Valid name']]);

        $xpath = $this->xpath(self::renderField($matrix));
        $invalid = $this->firstElement($xpath, '//input[@name="matrix[0][name]"]');
        $valid = $this->firstElement($xpath, '//input[@name="matrix[1][name]"]');
        $prototype = $this->firstElement($xpath, '//template//input');

        $this->assertStringContainsString('is-invalid', $invalid->getAttribute('class'));
        $this->assertStringNotContainsString('is-invalid', $valid->getAttribute('class'));
        $this->assertStringNotContainsString('is-invalid', $prototype->getAttribute('class'));
    }

    public function testCustomIdPrefix(): void
    {
        $matrix = Matrix::make('matrix')
            ->columns([
                'attribute',
            ])
            ->fields([
                'attribute' => Input::make(),
            ])
            ->idPrefix('custom-prefix')
            ->value([
                [
                    'attribute' => 'color',
                ],
            ]);

        $view = self::minifyRenderField($matrix);
        $input = self::minifyRenderField(
            Input::make('matrix[0][attribute]')
                ->value('color')
                ->id('custom-prefix-0-attribute')
        );

        $this->assertStringContainsString($input, $view);
    }
}
