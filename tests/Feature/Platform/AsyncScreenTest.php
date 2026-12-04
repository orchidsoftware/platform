<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\Platform;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Orchid\Platform\Models\User;
use Orchid\Tests\App\Layouts\DependentSumListener;
use Orchid\Tests\App\Screens\DeferredModalWithListScreen;
use Orchid\Tests\App\Screens\DependentListenerScreen;
use Orchid\Tests\TestFeatureCase;

class AsyncScreenTest extends TestFeatureCase
{
    public function testDeferredModalCanUseTheSameDataKeyAsTheTable(): void
    {
        Route::screen('modal-overlap', DeferredModalWithListScreen::class)
            ->middleware(Config::array('orchid.middleware.private'))
            ->name('test.modal-overlap');
        $entry = User::factory()->create(['name' => 'Selected row']);
        $this->actingAs($this->createAdminUser());

        $this->get(route('test.modal-overlap'))
            ->assertOk()
            ->assertSeeText('Selected row')
            ->assertDontSeeHtml('name="entries[name]"');

        $this->post(route('orchid.async', ['entry' => $entry->getKey()]), [
            '_screen'   => Crypt::encryptString(DeferredModalWithListScreen::class),
            '_call'     => 'loadEntry',
            '_template' => 'edit-entry',
        ])
            ->assertOk()
            ->assertSeeHtml('target="edit-entry"')
            ->assertSeeHtml('target="screen-state"')
            ->assertSeeHtml('name="entries[name]"')
            ->assertDontSeeHtml('name="entries[internal]"')
            ->assertSeeHtml('value="Selected row"');
    }

    public function testDeferredModalStillRespectsItsVisibility(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->post(route('orchid.async', ['entry' => $user->getKey()]), [
                '_screen'   => Crypt::encryptString(DeferredModalWithListScreen::class),
                '_call'     => 'loadHiddenEntry',
                '_template' => 'edit-entry',
            ])
            ->assertOk()
            ->assertSeeHtml('target="screen-state"')
            ->assertDontSeeHtml('target="edit-entry"');
    }

    /**
     * Test that the asynchronous dependent listener screen returns
     * the correct calculation result.
     */
    public function testAsyncDependentListenerScreen(): void
    {
        $response = $this
            ->actingAs($this->createAdminUser())
            ->post(route('orchid.async.listener', [
                'screen' => Crypt::encryptString(DependentListenerScreen::class),
                'layout' => Crypt::encryptString(DependentSumListener::class),
            ]), [
                'first'  => 2,
                'second' => 3,
            ]);

        $response->assertOk()
            ->assertSeeHtml('value="5"')
            ->assertSee('The result of adding');
    }

    /**
     * Test that an asynchronous request to a non-existing method
     * returns a 400 Bad Request status.
     */
    public function testAsyncMethodNotFoundScreen(): void
    {
        /** @var DependentSumListener $layout */
        $layout = $this->app->make(DependentSumListener::class);

        $response = $this
            ->actingAs($this->createAdminUser())
            ->post(route('orchid.async'), [
                '_screen'   => Crypt::encryptString(DependentListenerScreen::class),
                '_call'     => Str::random(),
                '_template' => $layout->getSlug(),
            ]);

        $response->assertStatus(Response::HTTP_BAD_REQUEST);
    }

    /**
     * Test that attempting to call a denied method asynchronously
     * returns a 400 Bad Request status.
     */
    public function testAsyncDeniedMethodScreen(): void
    {
        /** @var DependentSumListener $layout */
        $layout = $this->app->make(DependentSumListener::class);

        $response = $this
            ->actingAs($this->createAdminUser())
            ->post(route('orchid.async', [
                'first'  => 2,
                'second' => 3,
            ]), [
                '_screen'   => Crypt::encryptString(DependentListenerScreen::class),
                '_call'     => 'validate',
                '_template' => $layout->getSlug(),
            ]);

        $response
            ->assertStatus(Response::HTTP_BAD_REQUEST);
    }
}
