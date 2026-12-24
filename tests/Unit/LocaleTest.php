<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Orchid\Support\Facades\Orchid;
use Orchid\Tests\TestUnitCase;
use Symfony\Component\Finder\Finder;

class LocaleTest extends TestUnitCase
{
    public function testLoadTranslations(): void
    {
        $this->assertEquals(trans('Apply', [], 'ru'), 'Применить');
    }

    public function testTranslationsJsonValidation(): void
    {
        $this->getTranslationFiles()
            ->each(function (string $file): void {
                $content = File::get($file);

                $this->assertJson($content);
            });
    }

    public function testUsageAllTranslateString(): void
    {
        $this->getTranslationFiles()
            ->map(function (string $file): array {
                $content = File::get($file);

                $this->assertJson($content, "$file is not valid JSON");

                return array_keys(json_decode($content, true));
            })
            ->flatten()
            ->unique()
            ->each(function (string $translate): void {
                $this->assertTrue(
                    $this->checkUsageTranslateStringInProject($translate),
                    "The string '$translate' is not used in the project!"
                );
            });
    }

    /**
     * @return Collection<int, string>
     */
    protected function getTranslationFiles(): Collection
    {
        $patternPath = Orchid::path('resources/lang').'/*.json';

        $files = glob($patternPath);
        $this->assertNotFalse($files);

        return collect($files);
    }

    /**
     * Look for the key in project sources, including PHP literals joined at word boundaries.
     */
    protected function checkUsageTranslateStringInProject(string $string): bool
    {
        $concat = '[\'"]\s*\.\s*[\'"]';
        $pattern = str_replace(' ', "(?: | {$concat}|{$concat} )", preg_quote($string, '/'));

        return (new Finder)
            ->ignoreUnreadableDirs()
            ->followLinks()
            ->in([
                Orchid::path('src'),
                Orchid::path('stubs'),
                Orchid::path('routes'),
                Orchid::path('resources/views'),
            ])
            ->contains('/'.$pattern.'/')
            ->hasResults();
    }
}
