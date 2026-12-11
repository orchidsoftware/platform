<?php

declare(strict_types=1);

namespace Orchid\Platform\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Orchid\Access\Permissions;
use Orchid\Access\RoleAccess;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Metrics\Chartable;
use Orchid\Platform\Database\Factories\RoleFactory;
use Orchid\Screen\AsSource;

#[FilterableBy([
    'name'        => Like::class,
    'permissions' => Like::class,
])]
#[SortableBy([
    'name',
    'updated_at',
    'created_at',
])]
class Role extends Model
{
    /**
     * @use HasFactory<RoleFactory>
     */
    use AsSource, Chartable, Filterable, HasFactory, HasUuids, RoleAccess;

    /**
     * @var string
     */
    protected $table = 'roles';

    protected $fillable = [
        'name',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => Permissions::class,
        ];
    }
}
