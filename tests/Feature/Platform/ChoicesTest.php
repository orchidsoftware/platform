<?php

declare(strict_types=1);

namespace Orchid\Tests\Feature\Platform;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Orchid\Attachment\Models\Attachment;
use Orchid\Platform\Models\User;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Fields\Support\ChoicePayload;
use Orchid\Screen\LayoutFactory;
use Orchid\Screen\Repository;
use Orchid\Tests\App\EmptyUserModel;
use Orchid\Tests\TestFeatureCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/** @phpstan-type Scope array{name: string, parameters: list<mixed>} */
class ChoicesTest extends TestFeatureCase
{
    /**
     * @var Collection<int, User>
     */
    protected $users;

    protected function setUp(): void
    {
        parent::setUp();
        $this->users = User::factory()->count(10)->create([
            'name' => 'RelationTest',
        ]);
    }

    /**
     * @return list<array{Scope}>
     */
    public static function scopeList(): array
    {
        return [
            [['name' => 'asBuilder', 'parameters' => []]],
            [['name' => 'asCollection', 'parameters' => []]],
            [['name' => 'asArray', 'parameters' => []]],
        ];
    }

    /**
     * @param Scope $scope
     *
     * @throws \Throwable
     */
    #[DataProvider('scopeList')]
    public function testScopeModel(array $scope): void
    {
        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'email',
            key: 'id',
            scope: $scope,
        ));

        $json = $this->users->map(fn ($user) => [
            'value' => $user->id,
            'label' => $user->email,
        ])->toArray();

        $response->assertJson($json);
    }

    /**
     * @param Scope $scope
     *
     * @throws \Throwable
     */
    #[DataProvider('scopeList')]
    public function testAppendModel(array $scope): void
    {
        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'email',
            key: 'id',
            scope: $scope,
            append: 'full',
        ));

        $json = $this->users->map(fn ($user) => [
            'value' => $user->id,
            'label' => $user->name.' ('.$user->email.')',
        ])->toArray();

        $response->assertJson($json);
    }

    /**
     * @throws \Throwable
     */
    public function testParamsForScopeModel(): void
    {
        $user = $this->users->first();

        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'email',
            key: 'id',
            scope: [
                'name'       => 'asFilerId',
                'parameters' => [$user->id],
            ],
        ));

        $response->assertJson([
            ['value' => $user->id, 'label' => $user->email],
        ]);
    }

    public function testSearchColumns(): void
    {
        $user = $this->users->random();
        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'name',
            key: 'id',
            append: 'full',
            searchColumns: ['email'],
        ), [
            'search' => $user->email,
        ]);

        $response->assertJson([
            ['value' => $user->id, 'label' => $user->name.' ('.$user->email.')'],
        ]);
    }

    public function testEncryptedChoicePayload(): void
    {
        $user = $this->users->random();
        $payload = new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'name',
            key: 'id',
            scope: ['name' => 'asBuilder', 'parameters' => []],
            append: 'full',
            searchColumns: ['email'],
        );

        $response = $this
            ->actingAs($this->createAdminUser())
            ->post(route('orchid.choices'), [
                'search'  => $user->email,
                'choices' => (string) $payload,
            ]);

        $response->assertJson([
            ['value' => $user->id, 'label' => $user->name.' ('.$user->email.')'],
        ]);
    }

    public function testChoicePayloadSearchesAndLimitsResultsByChunk(): void
    {
        $users = User::factory()->count(3)->sequence(
            ['name' => 'Payload Chunk', 'email' => 'payload-chunk-1@example.com'],
            ['name' => 'Payload Chunk', 'email' => 'payload-chunk-2@example.com'],
            ['name' => 'Payload Chunk', 'email' => 'payload-chunk-3@example.com'],
        )->create();

        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'name',
            key: 'id',
            searchColumns: ['email'],
        ), [
            'search' => 'payload-chunk-',
            'chunk'  => 2,
        ]);

        $response->assertExactJson($users->take(2)->map(fn (User $user) => [
            'value' => $user->id,
            'label' => $user->name,
        ])->values()->all());
    }

    public function testSelectedAttachmentAndSearchUseTheSameFallbackLabel(): void
    {
        $attachment = Attachment::factory()->create(['original_name' => 'Release notes.pdf']);
        $layout = LayoutFactory::rows([
            Select::make('attachment')
                ->lazy()
                ->fromModel(Attachment::class, 'original_name')
                ->displayAppend('group'),
        ]);
        $form = $layout->build(new Repository(['attachment' => $attachment->id]));
        $this->assertNotNull($form);
        $html = $form->render();

        $this->actingAs($this->createAdminUser())
            ->post(route('orchid.choices'), [
                'choices' => Str::betweenFirst($html, 'data-select-choices-value="', '"'),
                'search'  => 'Release notes',
            ])
            ->assertExactJson([
                ['value' => $attachment->id, 'label' => 'Release notes.pdf'],
            ]);

        $this->assertStringContainsString('<option selected value="'.$attachment->id.'">Release notes.pdf</option>', $html);
    }

    public function testChoicePayloadSearchesPrimaryColumn(): void
    {
        $user = User::factory()->create([
            'name'  => 'Payload Primary Search',
            'email' => 'payload-primary@example.com',
        ]);

        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'name',
            key: 'id',
        ), [
            'search' => 'Payload Primary',
        ]);

        $response->assertExactJson([
            ['value' => $user->id, 'label' => $user->name],
        ]);
    }

    public function testChoicePayloadSearchesAdditionalColumnsAndUsesAppendLabel(): void
    {
        $user = User::factory()->create([
            'name'  => 'Payload Append',
            'email' => 'payload-append@example.com',
        ]);

        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'name',
            key: 'id',
            append: 'full',
            searchColumns: ['email'],
        ), [
            'search' => 'payload-append@example.com',
        ]);

        $response->assertExactJson([
            ['value' => $user->id, 'label' => 'Payload Append (payload-append@example.com)'],
        ]);
    }

    /**
     * @param Scope $scope
     */
    #[DataProvider('scopeList')]
    public function testChoicePayloadAppliesScopes(array $scope): void
    {
        $response = $this->postChoices(new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'email',
            key: 'id',
            scope: $scope,
        ), [
            'chunk' => 3,
        ]);

        $response->assertExactJson($this->users->take(3)->map(fn (User $user) => [
            'value' => $user->id,
            'label' => $user->email,
        ])->values()->all());
    }

    public function testSearchColumnsWithScopes(): void
    {
        $user = $this->users->random();
        $payload = new ChoicePayload(
            model: EmptyUserModel::class,
            name: 'email',
            key: 'id',
            scope: [
                'name'       => 'asBuilder',
                'parameters' => [],
            ],
            append: 'full',
            searchColumns: ['id'],
        );

        DB::enableQueryLog();

        $response = $this->postChoices($payload, [
            'search' => $user->email,
        ]);

        $queryLog = DB::getQueryLog();
        $latest_query = array_pop($queryLog);

        $response->assertJson([
            ['value' => $user->id, 'label' => $user->name.' ('.$user->email.')'],
        ]);

        $this->assertContains('select * from "users" where "name" = ? and ("email" like ? or "id" like ?) limit 10', $latest_query);
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return TestResponse<Response>
     */
    private function postChoices(ChoicePayload $payload, array $parameters = []): TestResponse
    {
        return $this
            ->actingAs($this->createAdminUser())
            ->post(route('orchid.choices'), [
                'choices' => (string) $payload,
                ...$parameters,
            ]);
    }
}
