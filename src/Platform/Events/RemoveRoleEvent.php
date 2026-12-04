<?php

declare(strict_types=1);

namespace Orchid\Platform\Events;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class RemoveRoleEvent
{
    use SerializesModels;

    /**
     * Roles that will be removed.
     *
     * @var Collection<array-key, mixed>
     */
    public $roles;

    /**
     * Create a new event instance.
     *
     * @param mixed                                                  $user User whose roles are removed.
     * @param Arrayable<array-key, mixed>|iterable<mixed>|int|string $role The roles to remove.
     */
    public function __construct(public mixed $user, mixed $role)
    {
        $this->roles = collect($role);
    }
}
