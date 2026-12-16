<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\HttpFilter;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereBetween;
use Orchid\Filters\Types\WhereDateBetween;
use Orchid\Filters\Types\WhereIn;
use Orchid\Filters\Types\WhereMinMax;
use Orchid\Screen\Layouts\Selection;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpKernel\Exception\HttpException;

class HttpFilterTest extends TestUnitCase
{
    public function testComputedColumnCanBeSortedLocally(): void
    {
        request()->replace([
            'sort' => '-posts_count',
        ]);

        $query = FilteredUser::query()
            ->withCount('posts')
            ->filter(
                sortableBy: ['posts_count'],
            );

        $this->assertStringContainsString(
            'order by "posts_count" desc',
            $query->toSql(),
        );
    }

    public function testLocalFiltersReplaceModelFiltersButKeepModelSorts(): void
    {
        request()->replace([
            'filter' => ['title' => 'Orchid', 'author_id' => 42],
            'sort'   => '-title',
        ]);

        $query = FilteredPost::filter(
            filterableBy: ['title' => Where::class],
        );

        $this->assertSame(
            'select * from "posts" where "title" = ? order by "title" desc',
            $query->toSql(),
        );

        $this->assertSame(['Orchid'], $query->getBindings());
    }

    public function testFilterOnlyDoesNotInheritOmittedLists(): void
    {
        request()->replace([
            'filter' => ['title' => 'Orchid', 'author_id' => 42],
            'sort'   => '-title',
        ]);

        $filtered = FilteredPost::filterOnly(filterableBy: ['title' => Where::class]);
        $sorted = FilteredPost::filterOnly(sortableBy: ['title']);

        $this->assertSame('select * from "posts" where "title" = ?', $filtered->toSql());
        $this->assertSame(['Orchid'], $filtered->getBindings());
        $this->assertSame('select * from "posts" order by "title" desc', $sorted->toSql());
    }

    public function testLocalSortsAreLimitedToOneQuery(): void
    {
        $filter = new HttpFilter(new Request([
            'filter' => ['author_id' => 42],
            'sort'   => ['title', '-views'],
        ]));

        $local = FilteredPost::filter(
            httpFilter: $filter,
            sortableBy: ['views'],
        );

        $ordinary = FilteredPost::filter(httpFilter: $filter);

        $this->assertSame(
            'select * from "posts" where "author_id" = ? order by "views" desc',
            $local->toSql(),
        );

        $this->assertSame(
            'select * from "posts" where "author_id" = ? order by "title" asc',
            $ordinary->toSql(),
        );
    }

    public function testEmptyListsDisableModelFiltersAndSorts(): void
    {
        request()->replace([
            'filter' => ['title' => 'Orchid'],
            'sort'   => '-title',
        ]);

        $query = FilteredPost::filter(
            filterableBy: [],
            sortableBy: [],
        );

        $this->assertSame('select * from "posts"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testColumnFiltersRequireBothTheParameterAndTheValue(): void
    {
        $filter = new class('author_id') extends Where
        {
            public function parameters(): array
            {
                return ['by_author'];
            }
        };

        request()->replace(['filter' => ['author_id' => 42]]);
        $this->assertSame('select * from "posts"', FilteredPost::filterOnly([$filter])->toSql());

        request()->replace(['by_author' => 1]);
        $this->assertSame('select * from "posts"', FilteredPost::filterOnly([$filter])->toSql());

        request()->replace(['by_author' => 1, 'filter' => ['author_id' => 0]]);
        $this->assertSame([0], FilteredPost::filterOnly([$filter])->getBindings());
    }

    public function testLikeMatchesPartOfTheTitle(): void
    {
        request()->replace(['filter' => ['title' => 'Laravel']]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString('"title" like ?', $query->toSql());
        $this->assertSame(['%Laravel%'], $query->getBindings());
    }

    public function testLikeUsesCaseInsensitiveSearchOnPostgres(): void
    {
        config(['database.default' => 'pgsql']);
        request()->replace(['filter' => ['summary' => 'orchid']]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString(' ilike ?', $query->toSql());
        $this->assertSame(['%orchid%'], $query->getBindings());
    }

    #[TestWith(['author_id', [1, 2]])]
    #[TestWith(['status', [['draft']]])]
    #[TestWith(['score', ['min' => [10]]])]
    #[TestWith(['score', '10'])]
    #[TestWith(['views', [[2], 10]])]
    #[TestWith(['views', [2]])]
    #[TestWith(['title', ['unexpected']])]
    #[TestWith(['published_at', ['start' => ['unexpected']]])]
    public function testInvalidFilterValuesAreRejected(string $column, mixed $value): void
    {
        request()->replace(['filter' => [$column => $value]]);

        try {
            FilteredPost::filter();
            $this->fail('Expected an invalid filter value to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(400, $exception->getStatusCode());
        }
    }

    /** @param string|list<string> $statuses */
    #[TestWith(['draft,published'])]
    #[TestWith([['draft', 'published']])]
    public function testWhereInAcceptsBothFormsOfTheStatusList(string|array $statuses): void
    {
        request()->replace(['filter' => ['status' => $statuses]]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString('"status" in (?, ?)', $query->toSql());
        $this->assertSame(['draft', 'published'], $query->getBindings());
    }

    public function testBetweenPreservesTheOrderOfTheBounds(): void
    {
        request()->replace(['filter' => ['views' => [2, 10]]]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString('"views" between ? and ?', $query->toSql());
        $this->assertSame([2, 10], $query->getBindings());
    }

    public function testScoreRangeIncludesBothBounds(): void
    {
        request()->replace(['filter' => ['score' => ['min' => 1, 'max' => 5]]]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString('"score" >= ? and "score" <= ?', $query->toSql());
        $this->assertSame([1, 5], $query->getBindings());
    }

    public function testMinimumScoreDoesNotRequireAMaximum(): void
    {
        request()->replace(['filter' => ['score' => ['min' => 1]]]);

        $query = FilteredPost::filter();

        $this->assertSame('select * from "posts" where "score" >= ?', $query->toSql());
        $this->assertSame([1], $query->getBindings());
    }

    public function testPublicationRangeIncludesBothDates(): void
    {
        request()->replace(['filter' => [
            'published_at' => ['start' => '2023-01-01', 'end' => '2023-02-01'],
        ]]);

        $query = FilteredPost::filter();

        $date = 'strftime(\'%Y-%m-%d\', "published_at")';
        $this->assertStringContainsString(
            "where $date >= cast(? as text) and $date <= cast(? as text)",
            $query->toSql(),
        );
        $this->assertSame(['2023-01-01', '2023-02-01'], $query->getBindings());
    }

    public function testStartDateDoesNotRequireAnEndDate(): void
    {
        request()->replace(['filter' => ['published_at' => ['start' => '2023-01-01']]]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString(
            'where strftime(\'%Y-%m-%d\', "published_at") >= cast(? as text)',
            $query->toSql(),
        );
        $this->assertSame(['2023-01-01'], $query->getBindings());
    }

    public function testExactAndPartialMatchesApplyTogether(): void
    {
        request()->replace(['filter' => [
            'author_id' => 42,
            'title'     => 'Laravel',
        ]]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString('"author_id" = ? and "title" like ?', $query->toSql());
        $this->assertSame([42, '%Laravel%'], $query->getBindings());
    }

    public function testSqlPunctuationInFilterValuesOnlyChangesBindings(): void
    {
        $text = "O'Reilly; -- draft";

        request()->replace(['filter' => [
            'author_id' => $text,
            'title'     => $text,
            'summary'   => $text,
        ]]);

        $query = FilteredPost::filter();

        $this->assertSame(
            'select * from "posts" where "author_id" = ? and "title" like ? and "summary" like ?',
            $query->toSql(),
        );

        $this->assertSame([$text, "%$text%", "%$text%"], $query->getBindings());
    }

    public function testEachListItemIsBoundSeparatelyEvenWhenItContainsQuotesOrCommas(): void
    {
        $statuses = ['draft', "editor's pick", 'archived, pending'];

        request()->replace(['filter' => ['status' => $statuses]]);

        $query = FilteredPost::filter();

        $this->assertSame('select * from "posts" where "status" in (?, ?, ?)', $query->toSql());
        $this->assertSame($statuses, $query->getBindings());
    }

    public function testSqlExpressionsCannotReplaceDeclaredFilterOrSortKeys(): void
    {
        request()->replace([
            'filter' => [
                'lower(title)' => 'ignored',
                'author_id'    => 7,
            ],
            'sort' => ['title', 'title desc', 'title, author_id'],
        ]);

        $query = FilteredPost::query()
            ->where('published', true)
            ->filter();

        $this->assertSame(
            'select * from "posts" where "published" = ? and "author_id" = ? order by "title" asc',
            $query->toSql(),
        );

        $this->assertSame([true, 7], $query->getBindings());
    }

    #[TestWith(['metadata->rank desc'])]
    #[TestWith(['metadata.rank, title'])]
    #[TestWith(['metadata->"rank"'])]
    public function testInvalidJsonSortPathsAreRejectedBeforeExecution(string $sort): void
    {
        $request = Request::create('/posts?'.http_build_query(['sort' => $sort]));

        try {
            FilteredPost::filter(httpFilter: new HttpFilter($request));
            $this->fail('Expected an invalid JSON path to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(400, $exception->getStatusCode());
        }
    }

    public function testUnknownColumnsAreIgnored(): void
    {
        request()->replace([
            'filter' => ['unknown' => 'ignored'],
            'sort'   => 'unknown',
        ]);

        $query = FilteredPost::filter();

        $this->assertSame('select * from "posts"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function testInjectedRequestSuppliesBothFiltersAndSorts(): void
    {
        request()->replace(['filter' => ['author_id' => 1]]);

        $request = new Request([
            'filter' => ['author_id' => 2],
            'sort'   => '-title',
        ]);

        $query = FilteredPost::filter(httpFilter: new HttpFilter($request));

        $this->assertSame(
            'select * from "posts" where "author_id" = ? order by "title" desc',
            $query->toSql(),
        );

        $this->assertSame([2], $query->getBindings());
    }

    public function testFiltersAndSortsUseTheCurrentJsonInput(): void
    {
        $request = Request::create(
            '/',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"filter":{"author_id":0},"sort":"-title"}',
        );

        $filter = new HttpFilter($request);

        $this->assertSame(0, $filter->getFilter('author_id'));
        $this->assertSame('desc', $filter->getSort('title'));

        $request->replace([
            'filter' => ['author_id' => 42],
            'sort'   => 'title',
        ]);

        $query = FilteredPost::filter(httpFilter: $filter);

        $this->assertSame(
            'select * from "posts" where "author_id" = ? order by "title" asc',
            $query->toSql(),
        );

        $this->assertSame([42], $query->getBindings());
        $this->assertSame(42, $filter->getFilter('author_id'));
        $this->assertSame('asc', $filter->getSort('title'));
        $this->assertSame('-title', $filter->revertSort('title'));
    }

    public function testReusingTheFilterAfterRemovingTheSortRestoresTheDefaultOrder(): void
    {
        request()->replace(['sort' => '-title']);
        $filter = new HttpFilter;

        $first = FilteredPost::filter(httpFilter: $filter)->defaultSort('id');

        request()->replace([]);

        $second = FilteredPost::filter(httpFilter: $filter)->defaultSort('id');

        $this->assertFalse($filter->isSort('title'));
        $this->assertSame('select * from "posts" order by "title" desc', $first->toSql());
        $this->assertSame('select * from "posts" order by "id" asc', $second->toSql());
    }

    public function testColumnAndCustomFiltersReadTheSameRequest(): void
    {
        $request = new Request(['filter' => ['author_id' => 42]]);
        $filter = new HttpFilter($request);

        $request->headers->set('X-Locale', 'fr');

        $query = FilteredPost::filter([PostLocaleFilter::class], $filter);

        $this->assertSame([42, 'fr'], $query->getBindings());
    }

    public function testAnInjectedRequestDoesNotLeakIntoTheNextUseOfAFilter(): void
    {
        $locale = new PostLocaleFilter;
        $locale->request = Request::create('/', server: ['HTTP_X_LOCALE' => 'de']);

        $request = Request::create('/', server: ['HTTP_X_LOCALE' => 'fr']);

        $first = FilteredPost::filter([$locale], new HttpFilter($request));
        $second = FilteredPost::filterOnly([$locale]);

        $this->assertSame(['fr'], $first->getBindings());
        $this->assertSame(['de'], $second->getBindings());
    }

    public function testSelectionFiltersReadTheInjectedRequest(): void
    {
        $request = new Request;
        $request->headers->set('X-Locale', 'fr');

        $selection = new class extends Selection
        {
            public function filters(): iterable
            {
                return [new PostLocaleFilter];
            }
        };

        $query = FilteredPost::filter($selection, new HttpFilter($request));

        $this->assertSame(['fr'], $query->getBindings());
    }

    public function testNullFiltersAreIgnored(): void
    {
        request()->replace(['filter' => ['author_id' => null]]);

        $query = FilteredPost::filter();

        $this->assertSame('select * from "posts"', $query->toSql());
    }

    public function testAnExactNullKeyTakesPrecedenceOverTheNestedValue(): void
    {
        request()->replace(['filter' => [
            'profile.city' => null,
            'profile'      => ['city' => 'Paris'],
        ]]);

        $filter = new HttpFilter;
        $city = new Where('profile.city');

        $this->assertNull($filter->getFilter('profile.city'));
        $this->assertNull($city->getHttpValue());
    }

    public function testFilterReadsTheUpdatedDottedKey(): void
    {
        $request = new Request(['filter' => ['profile' => ['city' => 'Paris']]]);
        $filter = new HttpFilter($request);

        $request->replace(['filter' => ['profile.city' => 'Lyon']]);

        $this->assertSame('Lyon', $filter->getFilter('profile.city'));
    }

    #[TestWith(['title', 'asc'])]
    #[TestWith(['-title', 'desc'])]
    public function testTableAndQueryUseTheSameSortDirection(string $sort, string $direction): void
    {
        $filter = new HttpFilter(new Request(['sort' => $sort]));

        $query = FilteredPost::filter(httpFilter: $filter);

        $this->assertTrue($filter->isSort('title'));
        $this->assertSame($direction, $filter->getSort('title'));
        $this->assertStringContainsString('order by "title" '.$direction, $query->toSql());
    }

    public function testInvalidSortValuesDoNotPreventSortingByAllowedColumns(): void
    {
        request()->replace(['sort' => [['unexpected'], '42', '-title']]);

        $query = FilteredPost::filter();

        $this->assertSame('select * from "posts" order by "title" desc', $query->toSql());
    }

    #[TestWith(['metadata.ru.name', 'asc'])]
    #[TestWith(['-metadata.ru.name', 'desc'])]
    public function testLegacyJsonSortPreservesTheDirection(string $sort, string $direction): void
    {
        request()->replace(['sort' => $sort]);

        $query = FilteredPost::filter();

        $this->assertStringContainsString(
            "order by json_extract(\"metadata\", '$.\"ru\".\"name\"') $direction",
            $query->toSql(),
        );
    }

    #[TestWith(['email'])]
    #[TestWith(['content->name'])]
    public function testValidColumnNamesRemainUnchanged(string $column): void
    {
        $this->assertSame($column, HttpFilter::sanitize($column));
    }

    #[TestWith(['metadata->->name'])]
    #[TestWith(['email->"%27))%23injectedSQL'])]
    public function testInvalidColumnNamesAreRejected(string $column): void
    {
        $this->expectException(HttpException::class);

        HttpFilter::sanitize($column);
    }
}

#[FilterableBy([
    'author_id'    => Where::class,
    'title'        => Like::class,
    'summary'      => Like::class,
    'status'       => WhereIn::class,
    'views'        => WhereBetween::class,
    'score'        => WhereMinMax::class,
    'published_at' => WhereDateBetween::class,
])]
#[SortableBy(['title', 'metadata'])]
class FilteredPost extends Model
{
    use Filterable;

    protected $table = 'posts';
}

class FilteredUser extends Model
{
    use Filterable;

    protected $table = 'users';

    /** @return HasMany<FilteredPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(FilteredPost::class, 'author_id');
    }
}

class PostLocaleFilter extends Where
{
    public function __construct()
    {
        parent::__construct('locale');
    }

    public function getHttpValue(): mixed
    {
        return $this->request->header('X-Locale');
    }
}
