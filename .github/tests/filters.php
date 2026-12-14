<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Where;

require getcwd().'/vendor/autoload.php';

#[FilterableBy(['status' => Where::class])]
#[SortableBy(['price'])]
class Product extends Model
{
    use Filterable;
}

$app = new Application;
$app->instance('request', Request::create('/products?filter[status]=active&sort=-price'));

$database = new Manager($app);
$database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$database->bootEloquent();

$query = Product::filters();

if ($query->toSql() !== 'select * from "products" where "status" = ? order by "price" desc'
    || $query->getBindings() !== ['active']) {
    throw new RuntimeException($query->toRawSql());
}
