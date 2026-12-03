<?php

declare(strict_types=1);

namespace Orchid\Access;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Orchid\Platform\Models\User;
use Orchid\Support\Facades\Orchid;

trait RoleAccess
{
    use StatusAccess;

    /**
     * Define the relationship with the users assigned to the role
     *
     * @return BelongsToMany<Model, $this>
     */
    public function users(): BelongsToMany
    {
        /** @var class-string<Model> $user */
        $user = Orchid::model(User::class);

        return $this->belongsToMany(
            $user,
            'role_users',
            'role_id',
            'user_id'
        );
    }

    /**
     * Get the number of active permissions assigned to the role.
     *
     * @deprecated Use $role->permissions->count() instead.
     */
    public function getCountPermissions(): int
    {
        return Permissions::make($this->permissions ?? [])->count();
    }

    /**
     * Override the deleted method to detach the users assigned to the role
     * before deleting the role
     *
     * @throws Exception
     */
    public function delete(): ?bool
    {
        $isSoftDeleted = array_key_exists(SoftDeletes::class, class_uses($this));

        if ($this->exists && ! $isSoftDeleted) {
            $this->users()->detach();
        }

        return parent::delete();
    }
}
