<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit\Filters;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\WhereDate;
use Orchid\Tests\TestUnitCase;

class WhereDateTest extends TestUnitCase
{
    public function testThePublicationDateIsBoundAsADate(): void
    {
        request()->replace(['filter' => ['published_at' => '2023-01-15']]);

        $query = DateFilteredTestModel::filters();

        $this->assertStringContainsString(
            'where strftime(\'%Y-%m-%d\', "published_at") = cast(? as text)',
            $query->toSql(),
        );
        $this->assertSame(['2023-01-15'], $query->getBindings());
    }

    public function testMissingDateLeavesTheQueryUnchanged(): void
    {
        $query = DateFilteredTestModel::filters();

        $this->assertSame('select * from "posts"', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }
}

#[FilterableBy(['published_at' => WhereDate::class])]
class DateFilteredTestModel extends Model
{
    use Filterable;

    protected $table = 'posts';
}
