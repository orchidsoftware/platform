<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\Platform;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Orchid\Platform\Models\User;
use Orchid\Tests\App\Screens\ModelRouteBindScreen;
use Orchid\Tests\TestFeatureCase;

class ScreenTest extends TestFeatureCase
{
    public function testRedirectForManyParams(): void
    {
        $this
            ->actingAs($this->createAdminUser())
            ->get(route('orchid.main', [
                'method' => 'any',
            ]))
            ->assertSuccessful();
    }

    public function testValidScreenRequestStillRendersAfterAMissingUser(): void
    {
        Route::screen('screen/users/{user}', ModelRouteBindScreen::class)
            ->middleware(Config::array('orchid.middleware.private'))
            ->name('screen.binding-recovery');

        $viewer = $this->createAdminUser();
        $deleted = User::factory()->create();
        $deleted->delete();

        $this->actingAs($viewer)
            ->get(route('screen.binding-recovery', $deleted->id))
            ->assertNotFound();

        $this->get(route('screen.binding-recovery', $viewer->id))
            ->assertOk()
            ->assertSeeHtml('value="'.e($viewer->email).'"');
    }
}
