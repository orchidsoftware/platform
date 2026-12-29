<?php

declare(strict_types=1);

namespace Orchid\Platform\Events;

use Illuminate\Queue\SerializesModels;
use Orchid\Attachment\Models\Attachment;

class UploadFileEvent
{
    use SerializesModels;

    public function __construct(public Attachment $attachment, public int $time)
    {
        // ..
    }
}
