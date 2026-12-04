<?php

declare(strict_types=1);

namespace Orchid\Attachment\Models;

use Exception;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Orchid\Attachment\MimeTypes;
use Orchid\Filters\AllowedFilters;
use Orchid\Filters\AllowedSorts;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Platform\Database\Factories\AttachmentFactory;
use Orchid\Platform\Models\User;
use Orchid\Screen\AsSource;
use Orchid\Support\Facades\Orchid;

/**
 * Class Attachment.
 *
 * @property-read string|null $url
 */
#[AllowedFilters([
    'name'          => Like::class,
    'original_name' => Like::class,
    'mime'          => Like::class,
    'extension'     => Like::class,
    'disk'          => Like::class,
    'group'         => Like::class,
])]
#[AllowedSorts([
    'name',
    'original_name',
    'mime',
    'extension',
    'disk',
    'group',
])]
class Attachment extends Model
{
    /**
     * @use HasFactory<AttachmentFactory>
     */
    use AsSource, Filterable, HasFactory, HasUuids, Sortable;

    protected $fillable = [
        'name',
        'original_name',
        'mime',
        'extension',
        'size',
        'path',
        'sort',
        'hash',
        'disk',
        'group',
    ];

    protected $appends = [
        'url',
        'relativeUrl',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    /**
     * Get the column name for sorting.
     */
    public function getSortColumnName(): string
    {
        return 'sort';
    }

    /**
     * Return the user associated with the attachment.
     *
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Orchid::model(User::class));
    }

    /**
     * Return the address by which you can access the file.
     */
    public function url(?string $default = null): ?string
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->getAttribute('disk'));
        $path = $this->physicalPath();

        return $path !== null && $disk->exists($path)
            ? $disk->url($path)
            : $default;
    }

    /**
     * Expose the attachment URL as an Eloquent attribute.
     */
    public function getUrlAttribute(): ?string
    {
        return $this->url();
    }

    /**
     * Return the path portion of a valid attachment URL.
     */
    public function getRelativeUrlAttribute(): ?string
    {
        $url = $this->url();

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return parse_url($url, PHP_URL_PATH) ?: null;
    }

    /**
     * Return the original filename or a generated name for blob uploads.
     */
    public function getTitleAttribute(): ?string
    {
        if ($this->original_name !== 'blob') {
            return $this->original_name;
        }

        return $this->name.'.'.$this->extension;
    }

    /**
     * Return the storage path when the attachment path and name are available.
     */
    public function physicalPath(): ?string
    {
        if (! isset($this->path, $this->name)) {
            return null;
        }

        return $this->path.$this->name.'.'.$this->extension;
    }

    /**
     * Delete the file only for the last attachment with this hash on the disk.
     *
     * @throws Exception
     *
     * @return bool|null
     */
    public function delete()
    {
        if ($this->exists) {
            if (static::where('hash', $this->hash)->where('disk', $this->disk)->limit(2)->count() <= 1) {
                // Physical removal a file.
                Storage::disk($this->disk)->delete($this->physicalPath());
            }
            $this->relationships()->delete();
        }

        return parent::delete();
    }

    /**
     * @return HasMany<Model, $this>
     */
    public function relationships()
    {
        return $this->hasMany(Orchid::model(Attachmentable::class), 'attachment_id');
    }

    /**
     * Get MIME type for file.
     */
    public function getMimeType(): string
    {
        $mimes = new MimeTypes;

        $type = $mimes->getMimeType($this->getAttribute('extension'));

        return $type ?? 'unknown';
    }

    /**
     * Accept a MIME pattern such as image/*.
     */
    public function isMime(string $type): bool
    {
        return Str::of($this->mime)->is($type);
    }

    public function isPhysicalExists(): bool
    {
        return Storage::disk($this->disk)->exists($this->physicalPath());
    }

    /**
     * Use the original filename for the download.
     *
     * @param array<string, string|list<string>> $headers
     *
     * @return mixed
     */
    public function download(array $headers = [])
    {
        return Storage::disk($this->disk)
            ->download($this->physicalPath(), $this->original_name, $headers);
    }
}
