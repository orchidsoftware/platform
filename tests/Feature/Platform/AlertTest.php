<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\Platform;

use Illuminate\Support\Facades\Route;
use Orchid\Support\Facades\Alert;
use Orchid\Tests\App\Layouts\DependentSumListener;
use Orchid\Tests\App\Screens\FindBySlugLayoutScreen;
use Orchid\Tests\TestFeatureCase;

class AlertTest extends TestFeatureCase
{
    public function testAnAlertIsConsumedWhenThePageDisplaysIt(): void
    {
        Route::middleware('web')->group(function () {
            Route::get('/alert-now', function () {
                Alert::warning('An immediate alert');

                return view('orchid::partials.alert');
            });

            Route::get('/alert-redirect', function () {
                Alert::info('An alert after redirect');

                return redirect('/alert-page');
            });

            Route::get('/alert-fragment', function () {
                Alert::info('An alert after a fragment');

                return (new FindBySlugLayoutScreen)->asyncBuild(
                    'asyncStub',
                    (new DependentSumListener('simple'))->getSlug(),
                );
            });

            Route::view('/alert-page', 'orchid::partials.alert');
        });

        $this->get('/alert-now')->assertOk()->assertSee('An immediate alert');
        $this->get('/alert-page')->assertOk()->assertDontSee('An immediate alert');

        $this->get('/alert-redirect')->assertRedirect('/alert-page');
        $this->get('/alert-page')->assertOk()->assertSee('An alert after redirect');
        $this->get('/alert-page')->assertOk()->assertDontSee('An alert after redirect');

        $this->get('/alert-fragment')->assertOk()->assertDontSee('An alert after a fragment');
        $this->get('/alert-page')->assertOk()->assertSee('An alert after a fragment');
    }
}
