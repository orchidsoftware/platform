<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Orchid\Attachment\Attachable;
use Orchid\Attachment\Contracts\Engine;
use Orchid\Attachment\File;
use Orchid\Attachment\Models\Attachment;
use Orchid\Platform\Models\User;
use Orchid\Tests\TestUnitCase;
use Orchid\Tests\Unit\Engine\CustomAttachmentGenerator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class AttachmentTest.
 */
class AttachmentTest extends TestUnitCase
{
    public function testCustomPathsRequireEngineSupport(): void
    {
        $file = new class($this->createStub(Engine::class)) extends File
        {
            public function __construct(Engine $engine)
            {
                $this->engine = $engine;
            }
        };

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The attachment engine does not support custom paths.');

        $file->path('custom');
    }

    /**
     * @var string
     */
    protected $disk;

    /**
     * @var string
     */
    protected $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk = 'public';
        $this->path = '/test';
    }

    public function testAttachmentFile(): void
    {
        $file = UploadedFile::fake()->create('document.xml', 200);
        $attachment = new File($file, $this->disk);

        /** @var Attachment $upload */
        $upload = $attachment->load();

        $this->assertEquals([
            'size' => $file->getSize(),
            'name' => $file->name,
        ], [
            'size' => $upload->size,
            'name' => $upload->original_name,
        ]);

        $path = $upload->physicalPath();
        $url = $upload->url();
        $this->assertIsString($path);
        $this->assertIsString($url);
        Storage::disk($this->disk)->assertExists($path);
        $this->assertStringContainsString($upload->name.'.xml', $url);
    }

    public function testAttachmentCustomEngineFile(): void
    {
        config()->set('orchid.attachment.generator', CustomAttachmentGenerator::class);
        $file = UploadedFile::fake()->create('document.xml', 200);
        $attachment = new File($file, $this->disk);

        /** @var Attachment $upload */
        $upload = $attachment->load();

        $this->assertEquals([
            'size' => $file->getSize(),
            'name' => $file->name,
        ], [
            'size' => $upload->size,
            'name' => $upload->original_name,
        ]);

        $path = 'custom/'.$upload->name.'.xml';

        Storage::disk($this->disk)->assertExists($path);
        $this->assertSame($path, $upload->physicalPath());
        $this->assertSame(Storage::disk($this->disk)->url($path), $upload->url());
    }

    public function testAttachmentCustomPath(): void
    {
        $file = UploadedFile::fake()->create('document.xml', 200);
        $attachment = new File($file, $this->disk);

        /** @var Attachment $upload */
        $upload = $attachment->path($this->path)->load();

        $this->assertEquals([
            'size' => $file->getSize(),
            'name' => $file->name,
        ], [
            'size' => $upload->size,
            'name' => $upload->original_name,
        ]);

        $path = $this->path.'/'.$upload->name.'.xml';

        Storage::disk($this->disk)->assertExists($path);
        $this->assertSame($path, $upload->physicalPath());
        $this->assertSame(Storage::disk($this->disk)->url($path), $upload->url());
    }

    public function testAttachmentImage(): void
    {
        $file = UploadedFile::fake()->image('avatar.jpg', 1920, 1080)->size(100);

        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertNotNull($upload->url());
    }

    public function testAttachmentUser(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $file = UploadedFile::fake()->image('user.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertTrue($user->is($upload->user));
    }

    public function testAttachmentUrlLink(): void
    {
        $file = UploadedFile::fake()->image('example.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertNotNull($upload->getUrlAttribute());
        $this->assertNotNull($upload->url());
    }

    public function testAttachmentUrlLinkNotFound(): void
    {
        $upload = new Attachment;

        $this->assertFalse($upload->isPhysicalExists());
        $this->assertNull($upload->url());
        $this->assertEquals('default', $upload->url('default'));
    }

    public function testAttachmentMimeType(): void
    {
        $file = UploadedFile::fake()->image('user.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertEquals('image/jpeg', $upload->getMimeType());
    }

    public function testAttachmentDelete(): void
    {
        $file = UploadedFile::fake()->create('delete.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $delete = $upload->delete();

        $this->assertTrue($delete);
    }

    public function testAttachmentCannotBeDeletedWithoutItsStoragePath(): void
    {
        $upload = (new File(UploadedFile::fake()->create('partial.jpg'), $this->disk))->load();
        $partial = Attachment::whereKey($upload->getKey())->firstOrFail(['id', 'hash', 'disk']);

        $this->expectException(FileNotFoundException::class);

        try {
            $partial->delete();
        } finally {
            $this->assertModelExists($upload);
        }
    }

    public function testDuplicateAttachmentUpload(): void
    {
        $file = UploadedFile::fake()->create('duplicate.jpg');
        $clone = clone $file;

        $upload = (new File($file, $this->disk))->load();
        $clone = (new File($clone, $this->disk))->load();

        $this->assertEquals($upload->url(), $clone->url());
        $this->assertNotEquals($upload->id, $clone->id);

        $upload->delete();
        $this->assertNotNull($clone->url());
    }

    public function testAttachmentUploadAllowingDuplicate(): void
    {
        $file = UploadedFile::fake()->create('duplicate.jpg');
        $clone = clone $file;

        $upload = (new File($file, $this->disk))->load();
        $clone = (new File($clone, $this->disk))->allowDuplicates()->load();

        $this->assertNotEquals($upload->url(), $clone->url());
        $this->assertNotEquals($upload->id, $clone->id);

        $upload->delete();
        $this->assertNotNull($clone->url());
    }

    public function testUnknownMimeTypeAttachmentUpload(): void
    {
        $file = UploadedFile::fake()->create('duplicate.gyhkjfewfowejg');
        $upload = (new File($file, $this->disk))->load();

        $this->assertEquals('unknown', $upload->getMimeType());
    }

    public function testUnknownExtensionAttachmentUpload(): void
    {
        $file = UploadedFile::fake()->create('unknown-file');
        $upload = (new File($file, $this->disk))->load();

        $this->assertEquals('bin', $upload->extension);
    }

    public function testAttachmentTitleAttribute(): void
    {
        $attachment = new Attachment([
            'original_name' => 'photo.jpg',
            'name'          => 'random',
            'extension'     => 'jpg',
        ]);

        $this->assertEquals($attachment->original_name, $attachment->getTitleAttribute());

        $attachment->original_name = 'blob';

        $this->assertEquals($attachment->name.'.'.$attachment->extension, $attachment->getTitleAttribute());
    }

    public function testAttachmentTrait(): void
    {
        $file = UploadedFile::fake()->create('relations');
        $upload = (new File($file, $this->disk))->load();

        $model = new class extends Model
        {
            use Attachable;
        };

        $model->setAttribute('id', 1);
        $model->attachment()->save($upload);

        $attachment = $model->attachment()
            ->get()
            ->first();

        $this->assertTrue($upload->is($attachment));

        $sql = $model->attachment()->toSql();
        $this->assertStringContainsString('order by "sort" asc', $sql);

        $sql = $model->attachment('documents')->toSql();
        $this->assertStringContainsString(' "group" = ?', $sql);
    }

    public function testIsMimeAttachment(): void
    {
        $file = UploadedFile::fake()->create('is-mime.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertTrue($upload->isMime('image/jpeg'));
        $this->assertFalse($upload->isMime('image/png'));
    }

    public function testIsPhysicalExistAttachment(): void
    {
        $file = UploadedFile::fake()->create('isPhysical.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertTrue($upload->isPhysicalExists());

        $attachment = new Attachment([
            'original_name' => 'photo.jpg',
            'name'          => 'random',
            'extension'     => 'jpg',
            'disk'          => 'public',
            'path'          => '2023/02/',
        ]);

        $this->assertFalse($attachment->isPhysicalExists());
    }

    public function testDownloadAttachment(): void
    {
        $file = UploadedFile::fake()->create('download.jpg');
        $attachment = new File($file, $this->disk);
        $upload = $attachment->load();

        $this->assertTrue($upload->download() instanceof StreamedResponse);
    }
}
