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
use PHPUnit\Framework\Attributes\TestWith;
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

        // A sort by rank reverses insertion order. The nested name reverses the literal key.
        DB::table('sortable_test_rows')->insert([
            [
                'name'          => 'Beta',
                'ordering_name' => 'Alpha',
                'metadata'      => json_encode([
                    'rank'         => 2,
                    'priority'     => 2,
                    'scores'       => [9],
                    'section.name' => 2,
                    'section'      => ['name' => 1],
                ]),
            ],
            [
                'name'          => 'Alpha',
                'ordering_name' => 'Beta',
                'metadata'      => json_encode([
                    'rank'         => 1,
                    'priority'     => 1,
                    'scores'       => [2],
                    'section.name' => 1,
                    'section'      => ['name' => 2],
                ]),
            ],
        ]);
    }

    /** @param list<string> $expected */
    #[TestWith(['metadata->rank', ['Alpha', 'Beta']])]
    #[TestWith(['-metadata->rank', ['Beta', 'Alpha']])]
    public function testDeclaredJsonPathSortsByRank(string $sort, array $expected): void
    {
        request()->replace(['sort' => $sort]);

        $names = SortableTestRow::filters()->pluck('name');

        $this->assertSame($expected, $names->all());
    }

    #[TestWith(['metadata->scores->0'])]
    #[TestWith(['metadata.scores.0'])]
    #[TestWith(['metadata.scores[0]'])]
    #[TestWith(['metadata->scores[0]'])]
    public function testCurrentAndLegacyUrlsSortByTheFirstScore(string $sort): void
    {
        request()->replace(['sort' => $sort]);

        $names = SortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Alpha', 'Beta'], $names->all());
    }

    public function testDeclaredJsonPathDoesNotAllowSiblingPaths(): void
    {
        request()->replace(['sort' => 'metadata->priority']);

        $names = SortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Beta', 'Alpha'], $names->all());
    }

    public function testExplicitSortUsesTheColumnsOfASubquery(): void
    {
        request()->replace(['sort' => '-id']);

        $projection = (new SortableTestRow)->setTable('sortable_projection');

        $ids = $projection->newQuery()
            ->fromSub(DB::table('sortable_test_rows')->select('id'), 'projection')
            ->filters()
            ->pluck('id')
            ->all();

        $this->assertSame([2, 1], $ids);
    }

    public function testDeclaredJsonKeyPreservesALiteralDot(): void
    {
        request()->replace(['sort' => 'metadata->section.name']);

        $names = SortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Alpha', 'Beta'], $names->all());
    }

    public function testLegacyDotsSelectTheNestedJsonKey(): void
    {
        request()->replace(['sort' => 'metadata.section.name']);

        $names = SortableTestRow::filters()
            ->defaultSort('id', 'desc')
            ->pluck('name');

        $this->assertSame(['Beta', 'Alpha'], $names->all());
    }

    public function testDeclaringTheJsonColumnAllowsMixedLegacyPaths(): void
    {
        request()->replace(['sort' => 'metadata->section.name']);

        $names = JsonColumnSortableTestRow::filters()
            ->defaultSort('id', 'desc')
            ->pluck('name');

        $this->assertSame(['Beta', 'Alpha'], $names->all());
    }

    /** @param list<string> $expected */
    #[TestWith(['metadata.scores.0', ['Alpha', 'Beta']])]
    #[TestWith(['-metadata.scores.0', ['Beta', 'Alpha']])]
    #[TestWith(['metadata.scores[0]', ['Alpha', 'Beta']])]
    #[TestWith(['metadata->scores[0]', ['Alpha', 'Beta']])]
    public function testJsonColumnAllowsArrayIndexes(string $sort, array $expected): void
    {
        request()->replace(['sort' => $sort]);

        $names = JsonColumnSortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame($expected, $names->all());
    }

    public function testDeclaredJsonColumnSortsByArrayIndexAtTheStartOfAPath(): void
    {
        DB::table('sortable_test_rows')->where('name', 'Beta')->update([
            'metadata' => '[{"scores":[9]}]',
        ]);

        DB::table('sortable_test_rows')->where('name', 'Alpha')->update([
            'metadata' => '[{"scores":[2]}]',
        ]);

        request()->replace(['sort' => 'metadata.0.scores.0']);

        $names = JsonColumnSortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Alpha', 'Beta'], $names->all());
    }

    #[TestWith(['metadata.scores[first]'])]
    #[TestWith(['metadata->scores[0]extra'])]
    public function testInvalidArrayIndexesAreRejected(string $sort): void
    {
        request()->replace(['sort' => $sort]);

        $this->expectException(HttpException::class);

        JsonColumnSortableTestRow::filters();
    }

    public function testDottedArrayIndexDoesNotAllowAnUndeclaredColumn(): void
    {
        request()->replace(['sort' => 'unlisted.scores.0']);

        $names = JsonColumnSortableTestRow::filters()
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Beta', 'Alpha'], $names->all());
    }

    public function testExplicitPlainSortStillUsesTheInjectedHttpFilter(): void
    {
        request()->replace(['sort' => '-name']);

        $names = SortableTestRow::filters(httpFilter: new OrderingNameHttpFilter)
            ->defaultSort('id')
            ->pluck('name');

        $this->assertSame(['Alpha', 'Beta'], $names->all());
    }

    public function testDeclaredJsonSortUsesTheInjectedHttpFilter(): void
    {
        DB::table('sortable_test_rows')->insert([
            'name'          => 'Gamma',
            'ordering_name' => 'Aaron',
            'metadata'      => '{"rank":3}',
        ]);

        request()->replace(['sort' => 'metadata->rank']);

        $names = SortableTestRow::filters(httpFilter: new OrderingNameHttpFilter)
            ->defaultSort('id', 'desc')
            ->pluck('name');

        $this->assertSame(['Gamma', 'Beta', 'Alpha'], $names->all());
    }

    /** @param list<string> $expected */
    #[TestWith(['accounts.name', ['Alpha', 'Beta']])]
    #[TestWith(['-accounts.name', ['Beta', 'Alpha']])]
    public function testCustomSortUsesTheTableAliasAndDirection(string $sort, array $expected): void
    {
        request()->replace(['sort' => $sort]);

        $names = SortableTestRow::query()
            ->from('sortable_test_rows', 'accounts')
            ->filters()
            ->pluck('name');

        $this->assertSame($expected, $names->all());
    }

    public function testRepeatedCustomSortKeepsItsPositionAndUsesTheLastDirection(): void
    {
        Schema::create('sortable_test_profiles', function (Blueprint $table): void {
            $table->unsignedBigInteger('row_id');
            $table->string('city');
        });

        DB::table('sortable_test_profiles')->insert([
            ['row_id' => 1, 'city' => 'Oslo'],
            ['row_id' => 2, 'city' => 'Riga'],
        ]);

        request()->replace(['sort' => ['profile.city', 'id', '-profile.city']]);
        $filter = new HttpFilter;

        $names = ProfileSortableTestRow::filters(httpFilter: $filter)
            ->pluck('sortable_test_rows.name');

        $this->assertSame(['Alpha', 'Beta'], $names->all());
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
        $query->join(
            'sortable_test_profiles',
            'sortable_test_profiles.row_id',
            '=',
            'sortable_test_rows.id',
        );

        $query->orderBy('sortable_test_profiles.city', $direction);
    }
}
