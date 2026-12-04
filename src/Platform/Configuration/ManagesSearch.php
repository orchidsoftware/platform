<?php

namespace Orchid\Platform\Configuration;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Orchid\Presenter\Presenter;
use Orchid\Screen\Contracts\Searchable;

trait ManagesSearch
{
    /**
     * Models included when the user searches across the dashboard.
     *
     * @var array<Model|class-string<Model>>
     */
    protected static array $registeredSearchModels = [];

    /**
     * Registers a set of models for which full-text search is required.
     *
     * @param array<Model|class-string<Model>> $models
     */
    public function registerSearch(array $models): static
    {
        static::$registeredSearchModels = array_merge(static::$registeredSearchModels, $models);

        return $this;
    }

    /**
     * Get the list of searchable models, ensuring uniqueness and resolving model instances.
     *
     * @return Collection<array-key, Model> The collection of searchable models.
     */
    public function getSearch(): Collection
    {
        return collect(static::$registeredSearchModels)
            ->unique()
            ->transform(static fn ($model) => is_object($model) ? $model : resolve($model));
    }

    /**
     * Execute a search across all registered models and return grouped results.
     *
     * @return Collection<array-key, array{label: string, result: LengthAwarePaginator<int, Presenter>}>
     */
    public function search(?string $query = null): Collection
    {
        return $this->getSearch()
            ->map(fn (Model $model) => $this->buildSearchResult($model, $query))
            ->filter();
    }

    /**
     * Build a single search result group for the given model.
     *
     * @throws \Throwable
     *
     * @return array{label: string, result: LengthAwarePaginator<int, Presenter>}|null
     */
    protected function buildSearchResult(Model $model, ?string $query): ?array
    {
        $presenter = optional($model)->presenter();

        throw_unless(
            $presenter instanceof Searchable,
            sprintf(
                "The presenter must implement '%s' for model %s.",
                Searchable::class,
                $model::class
            )
        );

        $result = $presenter->searchQuery($query)
            ->paginate($presenter->perSearchShow());

        if ($result->isEmpty()) {
            return null;
        }

        // @phpstan-ignore method.notFound (Larastan's paginator stub omits through()), method.notFound (Search models provide Presentable.)
        $result->through(static fn (Model $model) => $model->presenter());

        return [
            'label'  => $presenter->label(),
            'result' => $result,
        ];
    }
}
