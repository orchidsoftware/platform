<?php

declare(strict_types=1);

namespace Orchid\Tests\App;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Orchid\Access\Permissions;
use Orchid\Access\RoleAccess;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Metrics\Chartable;
use Orchid\Screen\AsSource;
use Orchid\Tests\App\Enums\RoleNames;

#[FilterableBy([
    'id'          => Where::class,
    'name'        => Like::class,
    'permissions' => Like::class,
])]
#[SortableBy([
    'id',
    'name',
    'updated_at',
    'created_at',
])]
class Role extends Model
{
    /** @use HasFactory<Factory<static>> */
    use AsSource, Chartable, Filterable, HasFactory, RoleAccess;

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * @var string
     */
    protected $table = 'roles';

    protected $fillable = [
        'id',
        'name',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => Permissions::class,
            'name'        => RoleNames::class,
        ];
    }
}
