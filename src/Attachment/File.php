<?php

declare(strict_types=1);

namespace Orchid\Attachment;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;
use League\Flysystem\UnableToWriteFile;
use LogicException;
use Orchid\Attachment\Contracts\Engine;
use Orchid\Attachment\Engines\Generator;
use Orchid\Attachment\Models\Attachment;
use Orchid\Platform\Events\ReplicateFileEvent;
use Orchid\Platform\Events\UploadFileEvent;
use Orchid\Support\Facades\Orchid;

/**
 * This class represents an uploaded file that can be saved to the disk
 */
class File
{
    /**
     * @var UploadedFile
     */
    protected $file;

    /**
     * @var Filesystem
     */
    protected $storage;

    /**
     * Disk name saved with the attachment record.
     *
     * @var string
     */
    protected $disk;

    /**
     * @var string|null
     */
    protected $group;

    /**
     * Configured generator for the metadata and storage path.
     *
     * @var Engine
     */
    protected $engine;

    /**
     * Skip reuse of an existing file with the same hash on this disk.
     *
     * @var bool
     */
    protected $duplicate = false;

    protected int $sort = 0;

    /**
     * Class constructor
     *
     * @param UploadedFile $file  - the uploaded file object to store
     * @param string       $disk  - the storage disk (defaults to the configured disk or 'public')
     * @param string       $group - the group to associate the file with
     */
    public function __construct(UploadedFile $file, ?string $disk = null, ?string $group = null)
    {
        // Abort the process if the file does not have an observable size
        abort_if($file->getSize() === false, 415, 'File failed to load.');

        $this->file = $file;
        $this->disk = $disk ?? config('orchid.attachment.disk', 'public');
        $this->storage = Storage::disk($this->disk);

        /** @var class-string<Engine> $generator */
        $generator = config('orchid.attachment.generator', Generator::class);

        // Create a new engine class instance to manage the file's associations
        $this->engine = new $generator($file);
        $this->group = $group;
    }

    /**
     * Load the file and either create a new entry or retrieve
     * an already stored entry matching the hash of the file
     *
     * @throws FilesystemException
     *
     * @return Attachment
     */
    public function load(): Model
    {
        $attachment = $this->getMatchesHash();
        $path = $attachment?->physicalPath();

        if ($attachment === null || $path === null) {
            return $this->save();
        }

        if (! $this->storage->exists($path)) {
            $this->writeFile(dirname($path), basename($path));
        }

        $attachment = $attachment->replicate()
            ->fill([
                'original_name' => $this->file->getClientOriginalName(),
                'sort'          => $this->sort,
                'group'         => $this->group,
            ])
            ->forceFill([
                'user_id' => Auth::id(),
            ]);

        $attachment->save();

        event(new ReplicateFileEvent($attachment, $this->engine->time()));

        return $attachment;
    }

    /**
     * Allow duplicates of the file
     *
     * @param bool $status - The status to allow/disable the duplicates
     *
     * @return $this
     */
    public function allowDuplicates(bool $status = true): self
    {
        $this->duplicate = $status;

        return $this;
    }

    /**
     * Retrieve an already stored entry matching the hash of the file
     *
     * @return Attachment|null
     */
    private function getMatchesHash()
    {
        if ($this->duplicate) {
            return null;
        }

        // @phpstan-ignore return.type (File events require Attachment models.)
        return Orchid::model(Attachment::class)::where('hash', $this->engine->hash())
            ->where('disk', $this->disk)
            ->first();
    }

    /**
     * Save the file to disk and create an attachment entry in the db
     *
     * @return Attachment
     */
    private function save(): Model
    {
        $this->writeFile($this->engine->path(), $this->engine->fullName());
        $attachment = Orchid::modelClass(Attachment::class)
            ->forceFill([
                'name'          => $this->engine->name(),
                'mime'          => $this->engine->mime(),
                'hash'          => $this->engine->hash(),
                'extension'     => $this->engine->extension(),
                'original_name' => $this->file->getClientOriginalName(),
                'size'          => $this->file->getSize(),
                'path'          => Str::finish($this->engine->path(), '/'),
                'disk'          => $this->disk,
                'group'         => $this->group,
                'user_id'       => Auth::id(),
                'sort'          => $this->sort,
            ]);

        $attachment->save();

        event(new UploadFileEvent($attachment, $this->engine->time()));

        return $attachment;
    }

    private function writeFile(string $directory, string $name): void
    {
        $storedPath = $this->storage->putFileAs($directory, $this->file, $name, [
            'mime_type' => $this->engine->mime(),
        ]);

        throw_if(
            $storedPath === false,
            UnableToWriteFile::class,
            "Unable to write attachment to disk [{$this->disk}]."
        );
    }

    /**
     * Set a custom path for the file
     *
     * @param string|null $path - The custom path to use for this file
     *
     * @return File
     */
    public function path(?string $path = null)
    {
        $setPath = [$this->engine, 'setPath'];

        if (! is_callable($setPath)) {
            throw new LogicException('The attachment engine does not support custom paths.');
        }

        $setPath($path);

        return $this;
    }

    /**
     * @return $this
     */
    public function sort(int $sort = 0)
    {
        $this->sort = $sort;

        return $this;
    }
}
