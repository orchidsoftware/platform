<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Orchid\Screen\Fields\RadioButtons;
use Orchid\Tests\App\Enums\RoleNames;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

class RadioButtonsTest extends TestFieldsUnitCase
{
    public function testSelectsTheOptionForABackedEnum(): void
    {
        $field = RadioButtons::make('role')
            ->options(['admin' => 'Administrator', 'user' => 'Regular user'])
            ->value(RoleNames::Admin);

        $xpath = $this->xpath(self::renderField($field));

        $this->assertCount(1, $this->elements($xpath, '//input[@checked]'));
        $this->assertSame('admin', $this->firstElement($xpath, '//input[@checked]')->getAttribute('value'));
    }
}
