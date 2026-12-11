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
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereDateStartEnd;
use Orchid\Filters\Types\WhereMaxMin;
use Orchid\Screen\TD;
use Orchid\Tests\TestUnitCase;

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

        DB::table('selector_test_users')->insert([
            ['id' => 1, 'name' => 'Zoe', 'metadata' => '{"languages":["fr"],"rank":10}'],
            ['id' => 2, 'name' => 'Amy', 'metadata' => '{"languages":["en"],"rank":2}'],
            ['id' => 3, 'name' => 'Max', 'metadata' => '{"languages":["en"],"rank":1}'],
        ]);

        DB::table('selector_test_profiles')->insert([
            ['id' => 1, 'user_id' => 1, 'city' => 'Berlin', 'published' => false, 'score' => 9],
            ['id' => 2, 'user_id' => 1, 'city' => 'Paris', 'published' => true, 'score' => 1],
            ['id' => 3, 'user_id' => 2, 'city' => 'Lyon', 'published' => true, 'score' => 5],
        ]);
    }

    public function testRelatedFilterUsesTheFormKeyAndRespectsTheRelationConstraint(): void
    {
        request()->replace(Request::create('/?filter[profile.city]=Lyon&filter[profile][city]=Paris')->query());

        $this->assertSame(['Amy'], SelectorTestUser::filters()->pluck('name')->all());

        request()->replace(Request::create('/?filter[profile][city]=Paris')->query());

        $this->assertSame(['Zoe'], SelectorTestUser::filters()->pluck('name')->all());

        request()->replace(Request::create('/?filter[profile.city]=Berlin')->query());

        $this->assertSame([], SelectorTestUser::filters()->pluck('name')->all());
    }

    public function testRelatedRangeRequiresBothBoundsOnTheSameRecord(): void
    {
        request()->replace(Request::create('/?filter[profiles.score][min]=3&filter[profiles.score][max]=7')->query());

        $this->assertSame(['Amy'], SelectorTestUser::filters()->pluck('name')->all());
    }

    public function testEmptyRangesIncludeUsersWithoutRelatedRows(): void
    {
        request()->replace(['filter' => [
            'profiles.score'       => ['min' => '', 'max' => null],
            'profiles.reviewed_on' => ['start' => '', 'end' => null],
        ]]);

        $this->assertSame(['Amy', 'Max', 'Zoe'], SelectorTestUser::filters()->orderBy('name')->pluck('name')->all());
    }

    public function testRelatedRangeAcceptsZeroAsABound(): void
    {
        DB::table('selector_test_profiles')->where('id', 3)->update(['score' => 0]);

        request()->replace(Request::create('/?filter[profiles.score][max]=0')->query());
        $this->assertSame(['Amy'], SelectorTestUser::filters()->pluck('name')->all());

        request()->replace(Request::create('/?filter[profiles.score][min]=0')->query());
        $this->assertSame(['Amy', 'Zoe'], SelectorTestUser::filters()->orderBy('name')->pluck('name')->all());
    }

    public function testHasOneSortRespectsTheRelationAndPreservesSortPriority(): void
    {
        request()->replace(['sort' => ['profile.city', '-id', '-profile.city']]);

        $page = SelectorTestUser::filters()->select('name')->paginate(10);

        $this->assertSame(['Zoe', 'Amy', 'Max'], $page->pluck('name')->all());
        $this->assertSame(3, $page->total());
    }

    public function testFilterSortAndEagerLoadingUseTheSameLatestProfile(): void
    {
        request()->replace(['sort' => '-latestProfile.city']);

        $users = SelectorTestUser::filters()->with('latestProfile')->has('latestProfile')->get();

        $this->assertSame(['Paris', 'Lyon'], $users->pluck('latestProfile.city')->all());

        request()->replace(['filter' => ['latestProfile.city' => 'Berlin']]);

        $this->assertSame([], SelectorTestUser::filters()->pluck('name')->all());

        request()->replace(['filter' => ['latestProfile.city' => 'Paris']]);

        $this->assertSame(['Zoe'], SelectorTestUser::filters()->pluck('name')->all());
    }

    public function testDeclaredLiteralJsonKeyIsSharedByTheFilterAndSort(): void
    {
        DB::table('selector_test_users')->where('id', 1)->update([
            'metadata' => '{"section.name":"Zulu","section":{"name":"Alpha"}}',
        ]);
        DB::table('selector_test_users')->where('id', 2)->update([
            'metadata' => '{"section.name":"Alpha","section":{"name":"Zulu"}}',
        ]);

        $key = 'metadata->section.name';
        request()->replace(['sort' => $key]);

        $names = SelectorTestUser::filters()->whereIn('id', [1, 2])->pluck('name')->all();
        $this->assertSame(['Amy', 'Zoe'], $names);

        request()->replace(['filter' => [$key => 'Zulu']]);

        $this->assertSame(['Zoe'], SelectorTestUser::filters()->pluck('name')->all());
    }

    public function testHasOneSortUsesTheSameProfileAsEagerLoading(): void
    {
        request()->replace(['sort' => 'orderedProfile.city']);

        $query = SelectorTestUser::with('orderedProfile')->has('orderedProfile')->filters();

        $this->assertSame(['Paris'], $query->getBindings());
        $this->assertSame(['Lyon', 'Paris'], $query->get()->pluck('orderedProfile.city')->all());
    }

    public function testSelfRelationSortAppliesQualifiedConditionsToTheRelatedRow(): void
    {
        DB::table('selector_test_profiles')->insert([
            ['user_id' => 1, 'city' => 'Athens', 'published' => true, 'score' => 4],
            ['user_id' => 1, 'city' => 'Vienna', 'published' => false, 'score' => 6],
        ]);

        request()->replace(['sort' => 'publishedSibling.city']);

        $profiles = SelectorTestProfile::with('publishedSibling')->filters()->get();

        $this->assertSame(
            ['Athens', 'Athens', 'Athens', 'Athens', 'Lyon'],
            $profiles->pluck('publishedSibling.city')->all(),
        );
    }

    public function testBelongsToSortUsesTheRelatedColumn(): void
    {
        request()->replace(['sort' => 'user.name']);

        $this->assertSame([3, 1, 2], SelectorTestProfile::filters()->defaultSort('id')->pluck('id')->all());
    }

    public function testDeclaringARelatedSelectorDoesNotAllowSiblingColumns(): void
    {
        request()->replace(['filter' => ['profile.score' => 5], 'sort' => '-profile.score']);

        $this->assertSame(['Zoe', 'Amy', 'Max'], SelectorTestUser::filters()->orderBy('id')->pluck('name')->all());
    }

    public function testJsonFilterAndSortUseTheRequestKeysFromTheTableHeader(): void
    {
        $filter = TD::make('metadata->languages->0')->filter();
        $rank = TD::make('metadata->rank')->sort();
        $heading = $this->xpath($filter->buildTh()->render());
        $input = $this->firstElement($heading, '//input[@form="filters"]');
        $this->assertSame('filter[metadata->languages->0]', $input->getAttribute('name'));

        request()->replace(Request::create($rank->buildSortUrl().'&'.http_build_query([
            'filter' => ['metadata->languages->0' => 'en'],
        ]))->query());

        $this->assertSame(['Max', 'Amy'], SelectorTestUser::filters()->pluck('name')->all());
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
#[SortableBy(['profile.city', 'orderedProfile.city', 'latestProfile.city', 'metadata', 'metadata->section.name'])]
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
