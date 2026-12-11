<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\HttpFilter;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Ilike;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereBetween;
use Orchid\Filters\Types\WhereDate;
use Orchid\Filters\Types\WhereDateStartEnd;
use Orchid\Filters\Types\WhereIn;
use Orchid\Filters\Types\WhereMaxMin;
use Orchid\Tests\TestUnitCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Class HttpFilterTest.
 */
class HttpFilterTest extends TestUnitCase
{
    public function testHttpIsSort(): void
    {
        request()->merge([
            'sort' => 'foobar',
        ]);

        $filter = new HttpFilter;
        $this->assertTrue($filter->isSort('foobar'));

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('order by "foobar" asc', $sql);
    }

    public function testLike(): void
    {
        request()->merge([
            'filter' => [
                'Like' => 'qux',
            ],
        ]);

        $this->assertStringContainsString('"Like" like ?', $this->getModelBuilder()->toSql());
        $this->assertContains('%qux%', $this->getModelBuilder()->getBindings());
    }

    public function testIlike(): void
    {
        request()->merge([
            'filter' => [
                'Ilike' => 'qux',
            ],
        ]);

        $this->assertStringContainsString('"Ilike" ILIKE ?', $this->getModelBuilder()->toSql());
        $this->assertContains('%qux%', $this->getModelBuilder()->getBindings());
    }

    public function testWhereIn(): void
    {
        request()->merge([
            'filter' => [
                'WhereIn' => 'bar,qux',
            ],
        ]);

        $query = $this->getModelBuilder();

        $this->assertStringContainsString('"WhereIn" in (?, ?)', $query->toSql());
        $this->assertSame(['bar', 'qux'], $query->getBindings());

        request()->merge([
            'filter' => [
                'WhereIn' => ['bar', 'qux'],
            ],
        ]);

        $query = $this->getModelBuilder();

        $this->assertStringContainsString('"WhereIn" in (?, ?)', $query->toSql());
        $this->assertSame(['bar', 'qux'], $query->getBindings());
    }

    public function testWhereBetween(): void
    {
        request()->merge([
            'filter' => [
                'WhereBetween' => [2, 10],
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('"WhereBetween" between ? and ?', $sql);
    }

    public function testFilterRange(): void
    {
        request()->merge([
            'filter' => [
                'WhereMaxMin' => ['min' => 1, 'max' => 5],
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('"WhereMaxMin" >= ? and "WhereMaxMin" <= ?', $sql);
    }

    public function testFilterRangePartial(): void
    {
        request()->merge([
            'filter' => [
                'WhereMaxMin' => ['min' => 1],
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('"WhereMaxMin" >= ?', $sql);
    }

    public function testFilterDateRange(): void
    {
        request()->merge([
            'filter' => [
                'WhereDateStartEnd' => ['start' => '2023-01-01', 'end' => '2023-02-01'],
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('strftime(\'%Y-%m-%d\', "WhereDateStartEnd") >= cast(? as text) and strftime(\'%Y-%m-%d\', "WhereDateStartEnd") <= cast(? as text)', $sql);
    }

    public function testFilterDateRangePartial(): void
    {
        request()->merge([
            'filter' => [
                'WhereDateStartEnd' => ['start' => '2023-01-01'],
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('where strftime(\'%Y-%m-%d\', "WhereDateStartEnd") >= cast(? as text)', $sql);
    }

    public function testMultiple(): void
    {
        request()->merge([
            'filter' => [
                'Where'  => '42',
                'Like'   => '42',
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString('"Where" = ?', $sql);
        $this->assertStringContainsString('"Like" like ?', $sql);
    }

    public function testUnknownAttributes(): void
    {
        request()->merge([
            'sort'   => 'unknown',
            'filter' => [
                'unknown' => 'not allow',
            ],
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringNotContainsStringIgnoringCase('order by "unknown"', $sql);
        $this->assertStringNotContainsStringIgnoringCase('"unknown" like ?', $sql);
    }

    public function testHttpSort(): void
    {
        $filter = new HttpFilter(new Request([
            'sort' => 'foobar',
        ]));

        $this->assertEquals('asc', $filter->getSort('foobar'));

        $filter = new HttpFilter(new Request([
            'sort' => '-foobar',
        ]));

        $this->assertEquals('desc', $filter->getSort('foobar'));
    }

    public function testInjectedRequestSuppliesBothFiltersAndSorts(): void
    {
        request()->replace(['filter' => ['Where' => 'global']]);
        $filter = new HttpFilter(new Request(['filter' => ['Where' => 'local'], 'sort' => '-foobar']));

        $query = $this->getModelBuilder($filter);

        $this->assertSame(
            'select * from "http_filter_test_models" where "Where" = ? order by "foobar" desc',
            $query->toSql(),
        );
        $this->assertSame(['local'], $query->getBindings());
    }

    public function testJsonRequestKeepsTheOriginalFilterWhenBuildingTheQuery(): void
    {
        $request = Request::create(
            '/',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"filter":{"Where":0}}',
        );
        $filter = new HttpFilter($request);

        $request->replace(['filter' => ['Where' => 42]]);

        $this->assertSame(0, $filter->getFilter('Where'));
        $this->assertSame([0], $this->getModelBuilder($filter)->getBindings());
    }

    public function testNullFiltersAreIgnored(): void
    {
        request()->replace(['filter' => ['Where' => null]]);

        $this->assertSame('select * from "http_filter_test_models"', $this->getModelBuilder()->toSql());
    }

    public function testInvalidSortValuesDoNotPreventSortingByAllowedColumns(): void
    {
        request()->replace(['sort' => [['unexpected'], '42', '-foobar']]);

        $this->assertSame(
            'select * from "http_filter_test_models" order by "foobar" desc',
            $this->getModelBuilder()->toSql(),
        );
    }

    public function testAnExactNullFilterKeyTakesPrecedenceOverTheNestedValue(): void
    {
        request()->replace(['filter' => [
            'profile.city' => null,
            'profile'      => ['city' => 'Paris'],
        ]]);

        $this->assertNull((new HttpFilter)->getFilter('profile.city'));
        $this->assertNull((new Where('profile.city'))->getHttpValue());
    }

    public function testHttpFilterKeepsTheValuesFromTheOriginalRequest(): void
    {
        $request = new Request(['filter' => ['profile' => ['city' => 'Paris']]]);
        $filter = new HttpFilter($request);

        $request->replace(['filter' => ['profile.city' => 'Lyon']]);

        $this->assertSame('Paris', $filter->getFilter('profile.city'));
    }

    public function testJSONSort(): void
    {
        request()->merge([
            'sort' => 'foobar.ru.name',
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString("order by json_extract(\"foobar\", '$.\"ru\".\"name\"') asc", $sql);

        request()->merge([
            'sort' => '-foobar.ru.name',
        ]);

        $sql = $this->getModelBuilder()->toSql();

        $this->assertStringContainsString("order by json_extract(\"foobar\", '$.\"ru\".\"name\"') desc", $sql);
    }

    public function testHttpSanitize(): void
    {
        $this->assertEquals('content->name', HttpFilter::sanitize('content->name'));
        $this->assertEquals('email', HttpFilter::sanitize('email'));
    }

    public function testEmptyJsonPathSegmentsAreRejected(): void
    {
        $this->expectException(HttpException::class);

        HttpFilter::sanitize('metadata->->name');
    }

    public function testHttpInjectedSQL(): void
    {
        $this->expectException(HttpException::class);

        HttpFilter::sanitize('email->"%27))%23injectedSQL');
    }

    /**
     * @return Builder<HttpFilterTestModel>
     */
    private function getModelBuilder(?HttpFilter $filter = null): Builder
    {
        $model = new HttpFilterTestModel;

        return $model->filters(null, $filter);
    }
}

#[FilterableBy([
    'WhereIn'           => WhereIn::class,
    'Like'              => Like::class,
    'Ilike'             => Ilike::class,
    'Where'             => Where::class,
    'WhereBetween'      => WhereBetween::class,
    'WhereMaxMin'       => WhereMaxMin::class,
    'WhereDate'         => WhereDate::class,
    'WhereDateStartEnd' => WhereDateStartEnd::class,
])]
#[SortableBy(['foobar'])]
class HttpFilterTestModel extends Model
{
    use Filterable;
}
