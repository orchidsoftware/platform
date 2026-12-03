<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Screen\Fields;

use Illuminate\Http\UploadedFile;
use Orchid\Attachment\File;
use Orchid\Attachment\Models\Attachment;
use Orchid\Screen\Fields\Attach;
use Orchid\Support\Init;
use Orchid\Tests\Unit\Screen\TestFieldsUnitCase;

class AttachTest extends TestFieldsUnitCase
{
    public function testStorage(): void
    {
        $attach = Attach::make('file');
        $this->assertSame('public', $attach->get('storage'));

        $attach = Attach::make('file')->storage('local');
        $this->assertSame('local', $attach->get('storage'));
        // @phpstan-ignore offsetAccess.notFound (storage() sets the visibility key.)
        $this->assertNull($attach->getAttributes()['visibility']);
    }

    public function testExceedMaxServerSize(): void
    {
        $uploadSize = Init::maxFileUpload(Init::MB) + 1;
        $upload = Attach::make('file')->maxFileSize($uploadSize);

        $this->expectException(\RuntimeException::class);
        $upload->render();
    }

    public function testNonDivisionGroup(): void
    {
        $imagesGroup = Attachment::factory()->create(['group' => 'images', 'original_name' => 'picture.png']);
        $docsGroup = Attachment::factory()->create(['group' => 'docs', 'original_name' => 'document.pdf']);

        $upload = Attach::make('file')->value([
            $docsGroup,
            $imagesGroup,
        ]);

        $view = self::renderField($upload);

        $this->assertStringContainsString('document.pdf', $view);
        $this->assertStringContainsString('picture.png', $view);
    }

    public function testDivisionGroup(): void
    {
        $imagesGroup = Attachment::factory()->create(['group' => 'images', 'original_name' => 'picture.png']);
        $docsGroup = Attachment::factory()->create(['group' => 'docs', 'original_name' => 'document.pdf']);

        // pass models
        $upload = Attach::make('file')
            ->group('images')
            ->value([
                $docsGroup,
                $imagesGroup,
            ]);

        $view = self::renderField($upload);

        $this->assertStringContainsString('picture.png', $view);
        $this->assertStringNotContainsString('document.pdf', $view);

        // pass ids
        $upload = Attach::make('file')
            ->group('images')
            ->value([
                $docsGroup->id,
                $imagesGroup->id,
            ]);

        $view = self::renderField($upload);

        $this->assertStringContainsString('picture.png', $view);
        $this->assertStringNotContainsString('document.pdf', $view);
    }

    public function testUploadedPath(): void
    {
        $file = UploadedFile::fake()->create('document.jpg', 200);
        $path = 'custom-path';
        $attachment = new File($file);
        $upload = $attachment->path($path)->load();

        $uploader = Attach::make('file')
            ->path($path);

        $view = self::renderField($uploader);

        $this->assertStringContainsString(sprintf('data-attach-path-value="%s"', $path), $view);
        $this->assertSame($upload->path, $path.'/');
    }
}
