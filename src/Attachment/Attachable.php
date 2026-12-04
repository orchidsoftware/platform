<?php

declare(strict_types=1);

namespace Orchid\Attachment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Orchid\Attachment\Models\Attachment;
use Orchid\Support\Facades\Orchid;

/**
 * This trait is used to relate or attach multiple files with Eloquent models.
 */
trait Attachable
{
    /**
     * Pass a group to limit the attachment relationship to that group.
     *
     * @deprecated Use the `attachment` method instead.
     * This method will be removed in the next major release.
     *
     * Get all the attachments associated with the given model.
     *
     * @return MorphToMany<Model, $this>
     */
    public function attachment(?string $group = null): MorphToMany
    {
        return $this->attachments($group);
    }

    /**
     * Get all the attachments associated with the given model.
     *
     * @return MorphToMany<Model, $this>
     */
    public function attachments(?string $group = null): MorphToMany
    {
        return $this->morphToMany(
            Orchid::model(Attachment::class),
            'attachmentable',
            'attachmentable',
            'attachmentable_id',
            'attachment_id'
        )
            ->when($group !== null, fn ($query) => $query->where('group', $group))
            ->orderBy('sort');
    }
}
