<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereDateStartEnd;
use Orchid\Filters\Types\WhereMaxMin;
use Orchid\Screen\TD;
use Orchid\Tests\TestUnitCase;
use PHPUnit\Framework\Attributes\TestWith;

class HttpFilterSelectorTest extends TestUnitCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('selector_test_users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->json('metadata');
        });

        Schema::create('selector_test_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('city');
            $table->boolean('published');
            $table->integer('score');
            $table->date('reviewed_on')->nullable();
        });

        $this->createUsers();
        $this->createProfiles();
    }

    private function createUsers(): void
    {
        DB::table('selector_test_users')->insert([
            ['id' => 1, 'name' => 'Zoe', 'metadata' => '{"languages":["fr"],"rank":10}'],
            ['id' => 2, 'name' => 'Amy', 'metadata' => '{"languages":["en"],"rank":2}'],
            ['id' => 3, 'name' => 'Max', 'metadata' => '{"languages":["en"],"rank":1}'],
        ]);
    }

    private function createProfiles(): void
    {
        // Zoe has two profiles, Amy has one and Max has none.
        DB::table('selector_test_profiles')->insert([
            ['id' => 1, 'user_id' => 1, 'city' => 'Berlin', 'published' => false, 'score' => 9],
            ['id' => 2, 'user_id' => 1, 'city' => 'Paris', 'published' => true, 'score' => 1],
            ['id' => 3, 'user_id' => 2, 'city' => 'Lyon', 'published' => true, 'score' => 5],
        ]);
    }

    public function testTheFormKeyTakesPrecedenceOverNestedInput(): void
    {
        $request = Request::create('/?filter[profile.city]=Lyon&filter[profile][city]=Paris');
        request()->replace($request->query());

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame(['Amy'], $names->all());
    }

    public function testNestedInputAlsoFiltersByCity(): void
    {
        request()->replace(Request::create('/?filter[profile][city]=Paris')->query());

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame(['Zoe'], $names->all());
    }

    public function testRelatedFilterBindsTheCityWithoutChangingTheRelationConstraint(): void
    {
        $city = "L'Haÿ-les-Roses";

        DB::table('selector_test_profiles')
            ->whereIn('city', ['Berlin', 'Lyon'])
            ->update(['city' => $city]);

        request()->replace(['filter' => ['profile.city' => $city]]);

        $query = SelectorTestUser::filters();

        $this->assertStringNotContainsString($city, $query->toSql());
        $this->assertSame([$city, true], $query->getBindings());
        $this->assertSame(['Amy'], $query->pluck('name')->all());
    }

    public function testJsonFilterTreatsQuotedTextAsAValue(): void
    {
        $value = "O'Reilly; -- draft";

        DB::table('selector_test_users')->where('name', 'Amy')->update([
            'metadata' => json_encode(['section.name' => $value]),
        ]);

        request()->replace(['filter' => ['metadata->section.name' => $value]]);

        $query = SelectorTestUser::filters();

        $this->assertStringNotContainsString($value, $query->toSql());
        $this->assertSame([$value], $query->getBindings());
        $this->assertSame(['Amy'], $query->pluck('name')->all());
    }

    public function testUnpublishedProfilesDoNotMatchTheCityFilter(): void
    {
        request()->replace(['filter' => ['profile.city' => 'Berlin']]);

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame([], $names->all());
    }

    public function testBothScoreBoundsMustMatchTheSameProfile(): void
    {
        // Zoe has scores of 1 and 9. Only Amy has a score inside the range.
        $request = Request::create('/?filter[profiles.score][min]=3&filter[profiles.score][max]=7');
        request()->replace($request->query());

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame(['Amy'], $names->all());
    }

    public function testEmptyRangesIncludeUsersWithoutRelatedRows(): void
    {
        request()->replace(['filter' => [
            'profiles.score'       => ['min' => '', 'max' => null],
            'profiles.reviewed_on' => ['start' => '', 'end' => null],
        ]]);

        $names = SelectorTestUser::filters()
            ->orderBy('name')
            ->pluck('name');

        $this->assertSame(['Amy', 'Max', 'Zoe'], $names->all());
    }

    /** @param list<string> $expected */
    #[TestWith(['max', ['Amy']])]
    #[TestWith(['min', ['Amy', 'Zoe']])]
    public function testZeroIsAValidScoreBound(string $bound, array $expected): void
    {
        DB::table('selector_test_profiles')->where('city', 'Lyon')->update(['score' => 0]);

        $request = Request::create("/?filter[profiles.score][$bound]=0");
        request()->replace($request->query());

        $names = SelectorTestUser::filters()
            ->orderBy('name')
            ->pluck('name');

        $this->assertSame($expected, $names->all());
    }

    public function testHasOneSortRespectsTheRelationAndPreservesSortPriority(): void
    {
        request()->replace(['sort' => ['profile.city', '-id', '-profile.city']]);

        $page = SelectorTestUser::filters()->select('name')->paginate(10);

        $this->assertSame(['Zoe', 'Amy', 'Max'], $page->pluck('name')->all());
        $this->assertSame(3, $page->total());
    }

    public function testSortingAndEagerLoadingUseTheSameLatestProfile(): void
    {
        request()->replace(['sort' => '-latestProfile.city']);

        $users = SelectorTestUser::filters()
            ->with('latestProfile')
            ->has('latestProfile')
            ->get();

        $this->assertSame(['Paris', 'Lyon'], $users->pluck('latestProfile.city')->all());
    }

    /** @param list<string> $expected */
    #[TestWith(['Berlin', []])]
    #[TestWith(['Paris', ['Zoe']])]
    public function testCityFilterUsesOnlyTheLatestProfile(string $city, array $expected): void
    {
        request()->replace(['filter' => ['latestProfile.city' => $city]]);

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame($expected, $names->all());
    }

    private function createConflictingJsonKeys(): void
    {
        // The literal key and the nested path produce opposite orders.
        DB::table('selector_test_users')->where('name', 'Zoe')->update([
            'metadata' => '{"section.name":"Zulu","section":{"name":"Alpha"}}',
        ]);

        DB::table('selector_test_users')->where('name', 'Amy')->update([
            'metadata' => '{"section.name":"Alpha","section":{"name":"Zulu"}}',
        ]);
    }

    public function testSortingPreservesADotInADeclaredJsonKey(): void
    {
        $this->createConflictingJsonKeys();

        request()->replace(['sort' => 'metadata->section.name']);

        $names = SelectorTestUser::filters()
            ->whereIn('name', ['Zoe', 'Amy'])
            ->pluck('name');

        $this->assertSame(['Amy', 'Zoe'], $names->all());
    }

    public function testFilteringPreservesADotInADeclaredJsonKey(): void
    {
        $this->createConflictingJsonKeys();

        request()->replace(['filter' => ['metadata->section.name' => 'Zulu']]);

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame(['Zoe'], $names->all());
    }

    public function testHasOneSortUsesTheSameProfileAsEagerLoading(): void
    {
        request()->replace(['sort' => 'orderedProfile.city']);

        $query = SelectorTestUser::with('orderedProfile')
            ->has('orderedProfile')
            ->filters();

        $cities = $query->get()->pluck('orderedProfile.city');

        $this->assertSame(['Paris'], $query->getBindings());
        $this->assertSame(['Lyon', 'Paris'], $cities->all());
    }

    public function testSelfRelationSortAppliesQualifiedConditionsToTheRelatedRow(): void
    {
        DB::table('selector_test_profiles')->insert([
            ['user_id' => 1, 'city' => 'Athens', 'published' => true, 'score' => 4],
            ['user_id' => 1, 'city' => 'Vienna', 'published' => false, 'score' => 6],
        ]);

        request()->replace(['sort' => 'publishedSibling.city']);

        $profiles = SelectorTestProfile::with('publishedSibling')
            ->filters()
            ->get();

        $this->assertSame(
            ['Athens', 'Athens', 'Athens', 'Athens', 'Lyon'],
            $profiles->pluck('publishedSibling.city')->all(),
        );
    }

    public function testBelongsToSortUsesTheRelatedColumn(): void
    {
        request()->replace(['sort' => 'user.name']);

        $cities = SelectorTestProfile::filters()
            ->defaultSort('id')
            ->pluck('city');

        $this->assertSame(['Lyon', 'Berlin', 'Paris'], $cities->all());
    }

    public function testDeclaringARelatedSelectorDoesNotAllowSiblingColumns(): void
    {
        request()->replace([
            'filter' => ['profile.score' => 5],
            'sort'   => '-profile.score',
        ]);

        $names = SelectorTestUser::filters()
            ->orderBy('id')
            ->pluck('name');

        $this->assertSame(['Zoe', 'Amy', 'Max'], $names->all());
    }

    public function testTableHeaderPreservesTheJsonArrayIndex(): void
    {
        $filter = TD::make('metadata->languages->0')->filter();

        $heading = $this->xpath($filter->buildTh()->render());
        $input = $this->firstElement($heading, '//input[@form="filters"]');

        $this->assertSame('filter[metadata->languages->0]', $input->getAttribute('name'));
    }

    public function testTableSortUrlCombinesWithTheJsonLanguageFilter(): void
    {
        $rank = TD::make('metadata->rank')->sort();
        $filter = http_build_query(['filter' => ['metadata->languages->0' => 'en']]);

        $request = Request::create($rank->buildSortUrl().'&'.$filter);
        request()->replace($request->query());

        $names = SelectorTestUser::filters()->pluck('name');

        $this->assertSame(['Max', 'Amy'], $names->all());
    }
}

#[FilterableBy([
    'profile.city'           => Where::class,
    'latestProfile.city'     => Where::class,
    'metadata->section.name' => Where::class,
    'profiles.score'         => WhereMaxMin::class,
    'profiles.reviewed_on'   => WhereDateStartEnd::class,
    'metadata->languages->0' => Where::class,
])]
#[SortableBy([
    'profile.city',
    'orderedProfile.city',
    'latestProfile.city',
    'metadata',
    'metadata->section.name',
])]
class SelectorTestUser extends Model
{
    use Filterable;

    protected $table = 'selector_test_users';

    /** @return HasOne<SelectorTestProfile, $this> */
    public function orderedProfile(): HasOne
    {
        return $this->hasOne(SelectorTestProfile::class, 'user_id')
            ->orderByRaw('city = ? desc', ['Paris'])
            ->latest('id');
    }

    /** @return HasOne<SelectorTestProfile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(SelectorTestProfile::class, 'user_id')->where('published', true);
    }

    /** @return HasOne<SelectorTestProfile, $this> */
    public function latestProfile(): HasOne
    {
        return $this->hasOne(SelectorTestProfile::class, 'user_id')->latestOfMany();
    }

    /** @return HasMany<SelectorTestProfile, $this> */
    public function profiles(): HasMany
    {
        return $this->hasMany(SelectorTestProfile::class, 'user_id');
    }
}

#[SortableBy(['user.name', 'publishedSibling.city'])]
class SelectorTestProfile extends Model
{
    use Filterable;

    protected $table = 'selector_test_profiles';

    /** @return HasOne<SelectorTestProfile, $this> */
    public function publishedSibling(): HasOne
    {
        return $this->hasOne(self::class, 'user_id', 'user_id')
            ->where('selector_test_profiles.published', true)
            ->latest('selector_test_profiles.id');
    }

    /** @return BelongsTo<SelectorTestUser, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(SelectorTestUser::class);
    }
}
