<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Process\Factory;
use Orchid\Support\Formats;
use Orchid\Support\Init;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SupportFormatsTest extends TestCase
{
    public function testUnixDateToTimeString(): void
    {
        $this->assertEquals('2018-05-07 23:30:20', Formats::toDateTimeString(1525735820));
    }

    public function testFormatBytes(): void
    {
        $this->assertEquals(0, Formats::formatBytes(0));
        $this->assertEquals('1000 bytes', Formats::formatBytes(1000));
        $this->assertEquals('1.95 KB', Formats::formatBytes(2000));
        $this->assertEquals('9.54 MB', Formats::formatBytes(10000000));
        $this->assertEquals('931.32 GB', Formats::formatBytes(1000000000000));
        $this->assertEquals('9.09 TB', Formats::formatBytes(10000000000000));
    }

    public function testConvertBytes(): void
    {
        $bytes = Init::toBytes('1G');

        $this->assertEquals(1048576, Init::convertBytesTo(Init::KB, $bytes));
        $this->assertEquals(1024, Init::convertBytesTo(Init::MB, $bytes));
        $this->assertEquals(1, Init::convertBytesTo(Init::GB, $bytes));

        $bytes = Init::toBytes('2M');

        $this->assertEquals(2048, Init::convertBytesTo(Init::KB, $bytes));
        $this->assertEquals(2, Init::convertBytesTo(Init::MB, $bytes));
        $this->assertEquals(0, Init::convertBytesTo(Init::GB, $bytes));

        $bytes = Init::toBytes('128K');

        $this->assertEquals(128, Init::convertBytesTo(Init::KB, $bytes));
        $this->assertEquals(0, Init::convertBytesTo(Init::MB, $bytes));
        $this->assertEquals(0, Init::convertBytesTo(Init::GB, $bytes));
    }

    #[DataProvider('uploadLimits')]
    public function testMaxFileUpload(string $postMaxSize, string $uploadMaxFilesize, int $expected): void
    {
        // PHP does not allow changing these directives at runtime.
        $result = (new Factory)
            ->newPendingProcess()
            ->run([
                PHP_BINARY,
                '-n',
                '-d', "post_max_size=$postMaxSize",
                '-d', "upload_max_filesize=$uploadMaxFilesize",
                '-r', 'require $argv[1]; echo Orchid\Support\Init::maxFileUpload();',
                dirname(__DIR__, 2).'/src/Support/Init.php',
            ])
            ->throw();

        $this->assertSame((string) $expected, $result->output());
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function uploadLimits(): array
    {
        return [
            'both limited'                         => ['8M', '2M', 2097152],
            'unlimited post size'                  => ['0', '2M', 2097152],
            'unlimited upload size'                => ['8M', '0', 8388608],
            'both unlimited'                       => ['0', '0', PHP_INT_MAX],
            'unlimited post size with minus one'   => ['-1', '2M', 2097152],
            'unlimited upload size with minus one' => ['2M', '-1', 2097152],
        ];
    }
}
