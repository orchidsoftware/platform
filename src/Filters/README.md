# Orchid Filters

Filter and sort Eloquent queries and load relationships using URL parameters. Orchid Filters works in Laravel applications without the Orchid admin panel.

## Installation

```sh
composer require orchid/filters
```

Orchid Platform 15 already includes this package.

## Getting started

Add the `Filterable` trait to your model. Use the attributes to choose which columns clients may filter or sort and which relationships they may request.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\Includable;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Where;

#[FilterableBy(['status' => Where::class])]
#[SortableBy(['price'])]
#[Includable(['category'])]
class Product extends Model
{
    use Filterable;

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
```

Call `filter()` before paginating. Use `withQueryString()` to keep the current filters in pagination links.

```php
public function index()
{
    return Product::filter()->paginate()->withQueryString();
}
```

The following request returns active products with their categories, most expensive first. Remove the minus sign to sort by ascending price.

```http
GET /products?filter[status]=active&sort=-price&include=category
```

## Loading relationships

When Laravel resolves a product through route model binding, call `loadIncludes()` to load only the missing relationships. For `GET /products/1?include=category`, the product itself is never queried again.

```php
public function show(Product $product)
{
    return $product->loadIncludes();
}
```

Separate multiple paths with commas. To accept `include=category.parent`, explicitly add `category.parent` to `Includable`. Allowing `category` alone does not grant access to nested relationships.

## Customizing a single query

With `filter()`, each argument replaces the corresponding list on the model. Omit a list to inherit it or pass `[]` to disable it.

```php
Product::filter(includable: [])->get();
```

Use `filterOnly()` to start with empty lists. This query accepts sorting by price and ignores URL filters and includes.

```php
Product::filterOnly(sortableBy: ['price'])->get();
```

## Custom filters

Extend `Orchid\Filters\QueryFilter` to reuse a query condition. A filter without parameters always runs when you pass it to the query.

```php
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\QueryFilter;

class InStock extends QueryFilter
{
    public function run(Builder $builder): Builder
    {
        return $builder->where('stock', '>', 0);
    }
}
```

```php
Product::filter([InStock::class])->get();
Product::filterOnly([InStock::class])->get();
```

The first query also uses the model's URL settings. The second applies only `InStock`.

For filters with form fields in an Orchid Platform application, extend `Orchid\Screen\Filter`.

## Contributing

This repository is a read-only split of [Orchid Platform](https://github.com/orchidsoftware/platform/tree/master/src/Filters). Please report issues and submit pull requests there.
