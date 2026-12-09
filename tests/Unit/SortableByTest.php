<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchid\Filters\Filterable;
use Orchid\Filters\HttpFilter;
use Orchid\Filters\Sort;
use Orchid\Filters\SortableBy;
use Orchid\Tests\TestUnitCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SortableByTest extends TestUnitCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sortable_test_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('ordering_name');
            $table->json('metadata');
        });

        DB::table('sortable_test_rows')->insert([
            [
                'name'          => 'Beta',
                'ordering_name' => 'Alpha',
                'metadata'      => '{"rank":2,"priority":2,"scores":[9],"section.name":2,"section":{"name":1}}',
            ],
            [
                'name'          => 'Alpha',
                'ordering_name' => 'Beta',
                'metadata'      => '{"rank":1,"priority":1,"scores":[2],"section.name":1,"section":{"name":2}}',
            ],
        ]);
    }

    public function testDeclaredJsonPathSortsTheRowsInBothDirections(): void
    {
        request()->merge(['sort' => 'metadata->rank']);
        $this->assertSame(['Alpha', 'Beta'], SortableTestRow::filters()->pluck('name')->all());

        request()->merge(['sort' => '-metadata->rank']);
        $this->assertSame(['Beta', 'Alpha'], SortableTestRow::filters()->pluck('name')->all());
    }

    public function testDeclaredJsonArrayPathAcceptsArrowIndexesAndLegacyUrls(): void
    {
        foreach (['metadata->scores->0', 'metadata.scores.0', 'metadata.scores[0]', 'metadata->scores[0]'] as $selector) {
            request()->merge(['sort' => $selector]);

            $names = SortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

            $this->assertSame(['Alpha', 'Beta'], $names);
        }
    }

    public function testDeclaredJsonPathDoesNotAllowSiblingPaths(): void
    {
        request()->merge(['sort' => 'metadata->priority']);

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

    public function testExplicitJsonSelectorPreservesALiteralDotInTheKey(): void
    {
        request()->merge(['sort' => 'metadata->section.name']);

        $names = SortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Alpha', 'Beta'], $names);

        request()->merge(['sort' => 'metadata.section.name']);

        $names = SortableTestRow::filters()->defaultSort('id', 'desc')->pluck('name')->all();

        $this->assertSame(['Beta', 'Alpha'], $names);
    }

    public function testDeclaredJsonColumnAcceptsLegacyMixedPath(): void
    {
        request()->merge(['sort' => 'metadata->section.name']);

        $names = JsonColumnSortableTestRow::filters()->defaultSort('id', 'desc')->pluck('name')->all();

        $this->assertSame(['Beta', 'Alpha'], $names);
    }

    public function testDeclaredJsonColumnSortsByDottedArrayIndex(): void
    {
        request()->merge(['sort' => 'metadata.scores.0']);
        $ascending = JsonColumnSortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        request()->merge(['sort' => '-metadata.scores.0']);
        $descending = JsonColumnSortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Alpha', 'Beta'], $ascending);
        $this->assertSame(['Beta', 'Alpha'], $descending);
    }

    public function testDeclaredJsonColumnSortsByArrayIndexAtTheStartOfAPath(): void
    {
        DB::table('sortable_test_rows')->where('id', 1)->update(['metadata' => '[{"scores":[9]}]']);
        DB::table('sortable_test_rows')->where('id', 2)->update(['metadata' => '[{"scores":[2]}]']);

        request()->merge(['sort' => 'metadata.0.scores.0']);

        $names = JsonColumnSortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testDeclaredJsonColumnAcceptsBracketedArrayIndexes(): void
    {
        foreach (['metadata.scores[0]', 'metadata->scores[0]'] as $selector) {
            request()->merge(['sort' => $selector]);

            $names = JsonColumnSortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

            $this->assertSame(['Alpha', 'Beta'], $names);
        }
    }

    public function testDeclaredJsonColumnRejectsNonNumericArrayIndexes(): void
    {
        request()->merge(['sort' => 'metadata.scores[first]']);

        $this->expectException(HttpException::class);

        JsonColumnSortableTestRow::filters();
    }

    public function testJsonArrayIndexMustEndItsPathSegment(): void
    {
        request()->merge(['sort' => 'metadata->scores[0]extra']);

        $this->expectException(HttpException::class);

        JsonColumnSortableTestRow::filters();
    }

    public function testDottedArrayIndexDoesNotAllowAnUndeclaredColumn(): void
    {
        request()->merge(['sort' => 'unlisted.scores.0']);

        $names = JsonColumnSortableTestRow::filters()->defaultSort('id')->pluck('name')->all();

        $this->assertSame(['Beta', 'Alpha'], $names);
    }

    public function testExplicitPlainSortStillUsesTheInjectedHttpFilter(): void
    {
        request()->merge(['sort' => '-name']);

        $names = SortableTestRow::filters(httpFilter: new OrderingNameHttpFilter)
            ->defaultSort('id')
            ->pluck('name')
            ->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
    }

    public function testDeclaredJsonSortUsesTheInjectedHttpFilter(): void
    {
        DB::table('sortable_test_rows')->insert([
            'name'          => 'Gamma',
            'ordering_name' => 'Aaron',
            'metadata'      => '{"rank":3}',
        ]);

        request()->merge(['sort' => 'metadata->rank']);

        $names = SortableTestRow::filters(httpFilter: new OrderingNameHttpFilter)
            ->defaultSort('id', 'desc')
            ->pluck('name')
            ->all();

        $this->assertSame(['Gamma', 'Beta', 'Alpha'], $names);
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

    public function testRepeatedCustomSortKeepsTheLastDirectionAndItsOriginalPosition(): void
    {
        Schema::create('sortable_test_profiles', function (Blueprint $table): void {
            $table->unsignedBigInteger('row_id');
            $table->string('city');
        });

        DB::table('sortable_test_profiles')->insert([
            ['row_id' => 1, 'city' => 'Oslo'],
            ['row_id' => 2, 'city' => 'Riga'],
        ]);

        request()->merge(['sort' => ['profile.city', 'id', '-profile.city']]);
        $filter = new HttpFilter;

        $names = ProfileSortableTestRow::filters(httpFilter: $filter)->pluck('sortable_test_rows.name')->all();

        $this->assertSame(['Alpha', 'Beta'], $names);
        $this->assertSame('desc', $filter->getSort('profile.city'));
    }
}

#[SortableBy([
    'id',
    'name',
    'metadata->rank',
    'metadata->scores->0',
    'metadata->section.name',
    'metadata->section->name',
    'accounts.name' => DeclaredColumnSort::class,
])]
class SortableTestRow extends Model
{
    use Filterable;

    protected $table = 'sortable_test_rows';
}

#[SortableBy(['metadata'])]
class JsonColumnSortableTestRow extends SortableTestRow {}

#[SortableBy(['id', 'profile.city' => ProfileCitySort::class])]
class ProfileSortableTestRow extends SortableTestRow {}

final class OrderingNameHttpFilter extends HttpFilter
{
    public static function sanitize(string $column): string
    {
        return match ($column) {
            'name'           => 'ordering_name',
            'metadata->rank' => 'ordering_name',
            default          => parent::sanitize($column),
        };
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

final class ProfileCitySort implements Sort
{
    /**
     * @param Builder<covariant Model> $query
     * @param 'asc'|'desc'             $direction
     */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->join('sortable_test_profiles', 'sortable_test_profiles.row_id', '=', 'sortable_test_rows.id')
            ->orderBy('sortable_test_profiles.city', $direction);
    }
}
