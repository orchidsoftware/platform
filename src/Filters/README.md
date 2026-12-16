# Orchid Filters

Filter and sort Eloquent queries using URL parameters. Works with Laravel without the Orchid admin panel.

```sh
composer require orchid/filters
```

Declare which columns a client can filter and sort.

```php
use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Where;

#[FilterableBy(['status' => Where::class])]
#[SortableBy(['price'])]
class Product extends Model
{
    use Filterable;
}
```

In your controller, apply the request before paginating.

```php
return Product::filters()->paginate()->withQueryString();
```

A request to `/products?filter[status]=active&sort=-price` returns active products with the highest prices first.
Use `sort=price` for ascending order.

Orchid Platform 15 already includes these filters. For filters with form fields, extend `Orchid\Screen\Filter` in your Platform application.
Report issues and send pull requests to [orchidsoftware/platform](https://github.com/orchidsoftware/platform).
