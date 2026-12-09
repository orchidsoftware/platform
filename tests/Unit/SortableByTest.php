<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchid\Filters\Filterable;
use Orchid\Filters\Sort;
use Orchid\Filters\SortableBy;
use Orchid\Tests\TestUnitCase;

class SortableByTest extends TestUnitCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sortable_test_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->json('metadata');
        });

        DB::table('sortable_test_rows')->insert([
            ['name' => 'Beta', 'metadata' => '{"rank":2,"priority":2,"scores":[9]}'],
            ['name' => 'Alpha', 'metadata' => '{"rank":1,"priority":1,"scores":[2]}'],
        ]);
    }

    public function testExplicitLaravelJsonSelectorSortsTheRowsInBothDirections(): void
    {
        request()->merge(['sort' => 'metadata.rank']);
        $this->assertSame(['Alpha', 'Beta'], SortableTestRow::filters()->pluck('name')->all());

        request()->merge(['sort' => '-metadata.rank']);
        $this->assertSame(['Beta', 'Alpha'], SortableTestRow::filters()->pluck('name')->all());
    }

    public function testExplicitJsonArraySelectorUsesLaravelSyntax(): void
    {
        request()->merge(['sort' => 'metadata.scores[0]']);

        $names = SortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testExplicitJsonSelectorDoesNotAllowSiblingPaths(): void
    {
        request()->merge(['sort' => 'metadata.priority']);

        $names = SortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Beta', 'Alpha'], $names);
    }

    public function testExplicitSortUsesTheColumnsOfASubquery(): void
    {
        request()->merge(['sort' => '-id']);

        $ids = (new SortableTestRow)->setTable('sortable_projection')
            ->newQuery()
            ->fromSub(DB::table('sortable_test_rows')->select('id'), 'projection')
            ->filters()
            ->pluck('id')
            ->all();

        $this->assertSame([2, 1], $ids);
    }

    public function testCustomSorterReceivesTheConfiguredPropertyAndDirection(): void
    {
        $table = (new SortableTestRow)->getTable();

        request()->merge(['sort' => 'accounts.name']);
        $ascending = SortableTestRow::query()->from($table, 'accounts')->filters()->pluck('name')->all();

        request()->merge(['sort' => '-accounts.name']);
        $descending = SortableTestRow::query()->from($table, 'accounts')->filters()->pluck('name')->all();

        $this->assertSame(['Alpha', 'Beta'], $ascending);
        $this->assertSame(['Beta', 'Alpha'], $descending);
    }
}

#[SortableBy([
    'id',
    'metadata->rank',
    'metadata->scores[0]',
    'accounts.name' => DeclaredColumnSort::class,
])]
class SortableTestRow extends Model
{
    use Filterable;

    protected $table = 'sortable_test_rows';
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
