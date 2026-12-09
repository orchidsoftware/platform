<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\PostgresBuilder;
use Illuminate\Support\Facades\DB;
use Orchid\Filters\Filterable;
use Orchid\Filters\Sort;
use Orchid\Filters\SortableBy;
use Orchid\Platform\Models\User;
use Orchid\Tests\TestUnitCase;
use PDO;

class SortableByTest extends TestUnitCase
{
    public function testWildcardSortsAnAliasedTable(): void
    {
        $this->createUsers();
        request()->merge(['sort' => 'name']);

        $names = WildcardSortableUser::query()
            ->from('users', 'accounts')
            ->filters()
            ->pluck('name')
            ->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testWildcardQualifiesColumnsWithTheAliasWhenJoining(): void
    {
        $this->createUsers();
        request()->merge(['sort' => 'name']);

        $names = WildcardSortableUser::query()
            ->from('users', 'accounts')
            ->join('users as matches', 'matches.id', '=', 'accounts.id')
            ->filters()
            ->pluck('accounts.name')
            ->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testWildcardSortsRowsFromASubquery(): void
    {
        $this->createUsers();
        request()->merge(['sort' => 'name']);

        $names = WildcardSortableUser::query()
            ->fromSub(User::query()->select('users.*'), 'accounts')
            ->filters()
            ->pluck('name')
            ->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testCustomSorterReceivesTheConfiguredProperty(): void
    {
        $this->createUsers();
        request()->merge(['sort' => 'accounts.name']);

        $names = CustomSortableUser::query()
            ->from('users', 'accounts')
            ->filters()
            ->pluck('name')
            ->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testPostgresJsonSortingRespectsTheModelDeclaration(): void
    {
        $sqlite = DB::connection();
        $sqlite->getSchemaBuilder()->create('sort_test_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->json('metadata');
        });
        $sqlite->table('sort_test_rows')->insert([
            ['name' => 'Beta', 'metadata' => '{"rank":1}'],
            ['name' => 'Alpha', 'metadata' => '{"rank":2}'],
        ]);

        $columns = $sqlite->getSchemaBuilder()->getColumns('sort_test_rows');
        foreach ($columns as &$column) {
            if ($column['name'] === 'metadata') {
                $column['type_name'] = 'json';
            }
        }
        unset($column);

        $schema = $this->createStub(PostgresBuilder::class);
        $schema->method('getColumns')->willReturn($columns);
        $schema->method('getColumnListing')->willReturn(array_column($columns, 'name'));

        // Use PostgreSQL's grammar and schema types with the in-process SQLite database.
        $postgres = new class($sqlite->getPdo(), $schema) extends PostgresConnection
        {
            public function __construct(PDO $pdo, private readonly PostgresBuilder $schema)
            {
                parent::__construct($pdo, '', '', ['driver' => 'pgsql']);
            }

            public function getSchemaBuilder(): PostgresBuilder
            {
                return $this->schema;
            }
        };

        config(['database.connections.sort_test' => ['driver' => 'pgsql']]);
        DB::extend('sort_test', static fn () => $postgres);

        request()->merge(['sort' => ['metadata', 'name']]);
        $this->assertSame(['Alpha', 'Beta'], WildcardSortableRecord::filters()->pluck('name')->all());

        request()->merge(['sort' => ['metadata.rank', 'name']]);
        $this->assertSame(['Alpha', 'Beta'], WildcardSortableRecord::filters()->pluck('name')->all());
        $this->assertSame(['Beta', 'Alpha'], ExplicitJsonSortableRecord::filters()->pluck('name')->all());

        request()->merge(['sort' => '-metadata.rank']);
        $this->assertSame(['Alpha', 'Beta'], ExplicitJsonSortableRecord::filters()->pluck('name')->all());

        request()->merge(['sort' => 'metadata']);
        $this->assertSame(['Alpha', 'Beta'], CustomSortableRecord::filters()->pluck('name')->all());
    }

    private function createUsers(): void
    {
        User::factory()->create(['name' => 'Beta']);
        User::factory()->create(['name' => 'Alpha']);
    }
}

#[SortableBy('*')]
class WildcardSortableUser extends Model
{
    use Filterable;

    protected $table = 'users';
}

#[SortableBy(['accounts.name' => DeclaredColumnSort::class])]
class CustomSortableUser extends WildcardSortableUser {}

#[SortableBy('*')]
class WildcardSortableRecord extends Model
{
    use Filterable;

    protected $connection = 'sort_test';

    protected $table = 'sort_test_rows';
}

#[SortableBy(['metadata', 'name'])]
class ExplicitJsonSortableRecord extends WildcardSortableRecord {}

#[SortableBy(['*', 'metadata' => MetadataNameSort::class])]
class CustomSortableRecord extends WildcardSortableRecord {}

final class MetadataNameSort implements Sort
{
    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderBy('name', $direction);
    }
}

final class DeclaredColumnSort implements Sort
{
    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderBy($property, $direction);
    }
}
