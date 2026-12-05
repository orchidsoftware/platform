<?php

declare(strict_types=1);

namespace Orchid\Tests\Browser\Fields;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Dusk\Browser;
use Orchestra\Testbench\Dusk\Options;
use Orchestra\Testbench\Dusk\TestCase;
use Orchid\Platform\Providers\FoundationServiceProvider;
use Orchid\Screen\Fields\BlockEditor;
use Orchid\Screen\Fields\DateRange;
use Orchid\Screen\Fields\DateTimer;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Markdown;
use Orchid\Screen\Fields\Matrix;
use Orchid\Screen\Fields\NumberRange;
use Orchid\Screen\Fields\RadioButtons;
use Orchid\Screen\Fields\UTM;
use Orchid\Screen\LayoutFactory;
use Orchid\Screen\Repository;

class BootstrapTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [FoundationServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('session.driver', 'file');
    }

    protected static function defineChromeDriver(): void
    {
        if ($binary = getenv('DUSK_CHROME_BINARY')) {
            static::useChromedriver($binary);
        }

        Options::withoutUI();
        parent::defineChromeDriver();
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->group(function () {
            Route::get('/bootstrap-fields', function () {
                $layout = LayoutFactory::tabs([
                    'Fields' => LayoutFactory::rows([
                        DateRange::make('period')->format('Y-m-d')->disableMobile()
                            ->value(['start' => '2026-10-10', 'end' => '2026-10-12']),
                        NumberRange::make('price')->value(['min' => 10, 'max' => 20]),
                        DateTimer::make('appointment')->format('Y-m-d')->allowEmpty()->disableMobile()->value('2026-10-10'),
                        DateTimer::make('locked')->allowEmpty()->readonly()->value('2026-10-10'),
                        RadioButtons::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->value('draft'),
                        Matrix::make('items')->columns(['Name' => 'name'])->maxRows(2)->value([['name' => 'Existing']]),
                        Markdown::make('notes')->readonly()->value('Existing notes'),
                        UTM::make('campaign_url'),
                        BlockEditor::make('content')->value([
                            'blocks' => [
                                ['type' => ['toString' => null], 'custom' => 'Keep this block'],
                                ['type' => 'paragraph', 'text' => 'Editable paragraph'],
                            ],
                        ]),
                    ]),
                    'Details' => LayoutFactory::rows([Input::make('details')->value('Saved details')]),
                ])->build(new Repository())->render();
                $token = csrf_token();

                return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                    .'<link rel="stylesheet" href="/bootstrap-assets/app.css"><script type="module" src="/bootstrap-assets/app.js"></script>'
                    .'</head><body class="bg-light"><main class="container py-3"><h1 class="h3">Bootstrap fields</h1>'
                    .'<form method="post" action="/bootstrap-fields" data-turbo="false"><input type="hidden" name="_token" value="'.$token.'">'
                    .$layout.'<button class="btn btn-default" type="submit">Save fields</button></form></main></body></html>';
            });
            Route::post('/bootstrap-fields', fn (Request $request) => response()->json($request->except('_token')));
        });

        Route::get('/bootstrap-assets/{file}', function (string $file) {
            abort_unless(in_array($file, ['app.js', 'app.css'], true), 404);
            $root = getenv('ORCHID_TEST_ASSET_PATH') ?: dirname(__DIR__, 3).'/public';

            return response()->file($root.'/assets/'.$file, [
                'Content-Type' => $file === 'app.js' ? 'application/javascript' : 'text/css',
            ]);
        });
    }

    public function testExistingValuesNativeControlsAndMatrixSurviveAtDesktopAndMobileWidths(): void
    {
        $this->browse(function (Browser $browser) {
            try {
                foreach ([1440, 390] as $width) {
                    $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', [
                        'cmd'    => 'Emulation.setDeviceMetricsOverride',
                        'params' => ['width' => $width, 'height' => 1000, 'deviceScaleFactor' => 1, 'mobile' => false],
                    ]);
                    $browser->visit('/bootstrap-fields')
                        ->waitUntil('document.querySelector("[name=appointment]")._flatpickr !== undefined');
                    $this->assertSame($width, $browser->script('return window.innerWidth')[0]);
                    $this->assertSame('true', $browser->attribute('[role="tab"].active', 'aria-selected'));
                    $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth')[0]);
                    $this->assertTrue($browser->script('return document.querySelector("[name=locked]").closest("[data-controller=datetime]").querySelector("button").disabled')[0]);
                    $this->assertTrue($browser->script('return [...document.querySelectorAll("[data-controller=markdown] button")].every(button => button.disabled)')[0]);
                    $radioId = $browser->attribute('input[name="status"][value="published"]', 'id');
                    $browser->click('label[for="'.$radioId.'"]')
                        ->click('[data-action="matrix#addRow"]')
                        ->type('items[1][name]', 'Added')
                        ->assertMissing('[data-action="matrix#addRow"]')
                        ->click('[data-controller="matrix"] tbody tr:first-child [data-action="matrix#deleteRow"]')
                        ->assertVisible('[data-action="matrix#addRow"]')
                        ->click('[name="appointment"] + button')
                        ->assertInputValue('appointment', '')
                        ->click('[role="tablist"] li:last-child a')
                        ->assertVisible('input[name="details"]')
                        ->click('[role="tablist"] li:first-child a');
                    $this->assertSame('true', $browser->attribute('[role="tab"].active', 'aria-selected'));
                    if ($directory = getenv('ORCHID_UI_SCREENSHOTS')) {
                        $browser->driver->takeScreenshot($directory.'/bootstrap-'.$width.'.png');
                    }
                    $browser->press('Save fields')->waitForText('Added');
                    $payload = json_decode($browser->script('return document.querySelector("pre")?.textContent ?? document.body.textContent')[0], true, 512, JSON_THROW_ON_ERROR);
                    $this->assertSame(['start' => '2026-10-10', 'end' => '2026-10-12'], $payload['period']);
                    $this->assertSame(['min' => '10', 'max' => '20'], $payload['price']);
                    $this->assertSame('published', $payload['status']);
                    $this->assertSame(['Added'], array_column($payload['items'], 'name'));
                    $this->assertSame('Existing notes', $payload['notes']);
                    $this->assertSame('Saved details', $payload['details']);
                }
            } finally {
                $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', [
                    'cmd'    => 'Emulation.clearDeviceMetricsOverride',
                    'params' => (object) [],
                ]);
            }
        });
    }

    public function testBlockEditorPreservesAnUnsupportedBlockWhenEditingTheNextBlock(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/bootstrap-fields')
                ->waitForText('Editable paragraph')
                ->assertSee('Unsupported block.')
                ->keys('[data-block-type="paragraph"] [contenteditable="true"]', '{end}', ' updated')
                ->press('Save fields')
                ->waitForText('Editable paragraph updated');

            $payload = json_decode($browser->script('return document.querySelector("pre")?.textContent ?? document.body.textContent')[0], true, 512, JSON_THROW_ON_ERROR);
            $blocks = json_decode($payload['content'], true, 512, JSON_THROW_ON_ERROR)['blocks'];

            $this->assertSame(['type' => ['toString' => null], 'custom' => 'Keep this block'], $blocks[0]);
            $this->assertSame('Editable paragraph updated', $blocks[1]['text']);
        });
    }

    public function testUtmGeneratorAcceptsWebAndNonHttpUrls(): void
    {
        $this->browse(function (Browser $browser) {
            $urls = [
                'https://user:pass@example.test/items?ref=archive#fragment'    => 'https://example.test/items?utm_source=email-and-web',
                'urn:uuid:550e8400-e29b-41d4-a716-446655440000'                => 'urn:uuid:550e8400-e29b-41d4-a716-446655440000?utm_source=email-and-web',
            ];

            foreach ($urls as $input => $expected) {
                $browser->visit('/bootstrap-fields')
                    ->type('campaign_url', $input)
                    ->press('Generate UTM')
                    ->waitFor('[data-utm-target="source"]')
                    ->type('[data-utm-target="source"]', 'Email & web')
                    ->press('Generate URL')
                    ->assertInputValue('campaign_url', $expected);
            }
        });
    }

    public function testMapCentersTheMarkerWhenOpeningATabWithACustomId(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', [
                'cmd'    => 'Network.setBlockedURLs',
                'params' => ['urls' => ['*://*.tile.openstreetmap.org/*']],
            ]);
            $browser->visit('/bootstrap-fields')->waitUntil('Boolean(window.application)');
            $browser->script(<<<'JS'
document.querySelector('main').insertAdjacentHTML('beforeend', `
    <div class="nav" role="tablist">
        <a data-bs-toggle="tab" href="#geo:details">Open map</a>
    </div>
    <div class="tab-content">
        <div class="tab-pane" id="geo:details">
            <div data-controller="map" data-map-id="preview-map" data-map-zoom="12">
                <div id="preview-map" style="width: 320px; height: 160px"></div>
                <input data-map-target="lat" value="48.85">
                <input data-map-target="lng" value="2.35">
            </div>
        </div>
    </div>
`);
JS);

            $browser->waitUntil('document.querySelector("#preview-map").classList.contains("leaflet-container")')
                ->click('a[href="#geo:details"]')
                ->waitFor('#preview-map .leaflet-marker-icon');

            [$x, $y] = $browser->script(<<<'JS'
const map = document.querySelector('#preview-map');
const bounds = map.getBoundingClientRect();
const marker = map.querySelector('.leaflet-marker-icon').getBoundingClientRect();
return [marker.left + marker.width / 2 - bounds.left, marker.bottom - bounds.top];
JS)[0];

            $this->assertEqualsWithDelta(160, $x, 1);
            $this->assertEqualsWithDelta(80, $y, 1);
        });
    }
}
