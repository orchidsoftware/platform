<?php

namespace Orchid\Tests\Unit\Screen;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Orchid\Platform\Models\User;
use Orchid\Screen\TD;
use Orchid\Tests\App\Components\SimpleShowValue;
use Orchid\Tests\App\Components\SimpleShowValueWithArguments;
use Orchid\Tests\App\EmptyUserModel;
use Orchid\Tests\TestUnitCase;

class TDComponentAsValueTest extends TestUnitCase
{
    /**
     * @var Collection|Model|mixed
     */
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->make();
    }

    public function testTdSimpleComponent(): void
    {
        $view = TD::make('email')
            ->asComponent(SimpleShowValue::class)
            ->buildTd($this->user);

        $this->assertStringContainsString($this->user->email, $view);
    }

    public function testComponentReadsAnAttributeFromAPlainEloquentModel(): void
    {
        $user = (new EmptyUserModel)->forceFill(['email' => 'reader@example.org']);

        $view = TD::make('email')
            ->asComponent(SimpleShowValue::class)
            ->buildTd($user);

        $this->assertStringContainsString('reader@example.org', $view->render());
    }

    public function testTdWithoutArgumentComponent(): void
    {
        $view = TD::make('email')
            ->asComponent(SimpleShowValueWithArguments::class)
            ->buildTd($this->user);

        $this->assertStringContainsString("Hello {$this->user->email} from Alexandr", $view);
        $this->assertStringContainsString(app()->version(), $view);
    }

    public function testTdArgumentComponent(): void
    {
        $view = TD::make('email')
            ->asComponent(SimpleShowValueWithArguments::class, [
                'from' => 'Sasha',
            ])
            ->buildTd($this->user);

        $this->checkedArgument($view);
    }

    public function testTdArgumentView(): void
    {
        $view = TD::make('email')
            ->asComponent(SimpleShowValueWithArguments::class, [
                'from' => 'Sasha',
            ])
            ->buildTd($this->user);

        $this->checkedArgument($view);
    }

    public function testTdArgumentViewUsingComponent(): void
    {
        $view = TD::make('email')
            ->usingComponent(SimpleShowValueWithArguments::class, from: 'Sasha')
            ->buildTd($this->user);

        $this->checkedArgument($view);
    }

    public function testTdArgumentViewWithClosureArgument(): void
    {
        $view = TD::make('email')
            ->asComponent(SimpleShowValueWithArguments::class, [
                'from' => fn (): string => 'Sasha',
            ])
            ->buildTd($this->user);

        $this->checkedArgument($view);
    }

    public function testTdAnonymousComponentWithClosureArguments(): void
    {
        $view = TD::make('email')
            ->asComponent('exemplar::simple-anonymous-component', [
                'property1' => fn ($email): string => $email.'3333',
                'property2' => fn ($email): string => $email.'4444',
            ])
            ->buildTd($this->user);

        $this->assertStringContainsString($this->user->email.'3333', $view);
        $this->assertStringContainsString($this->user->email.'4444', $view);
    }

    protected function checkedArgument(View $view): void
    {
        $html = $view->render();

        $this->assertStringContainsString("Hello {$this->user->email} from Sasha", $html);
        $this->assertStringContainsString(app()->version(), $html);
    }
}
