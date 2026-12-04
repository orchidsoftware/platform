<?php

declare(strict_types=1);

namespace Orchid\Tests\Unit;

use Illuminate\Support\Carbon;
use Orchid\Metrics\TimeCollection;
use Orchid\Platform\Models\User;
use Orchid\Tests\TestUnitCase;

class MetricsTest extends TestUnitCase
{
    public function testGroupCount(): void
    {
        User::factory()->count(5)->create([
            'name' => true,
        ]);

        User::factory()->count(8)->create([
            'name' => false,
        ]);

        $group = User::countForGroup('name');

        $this->assertContains(8, $group->pluck('value')->toArray());
        $this->assertContains(5, $group->pluck('value')->toArray());

        $this->assertSame([
            'labels'   => ['0', '1'],
            'datasets' => [['values' => [8, 5]]],
        ], $group->toChart());

        $namedLabel = $group->toChart(static fn (bool $title) => $title ? 'Enabled' : 'Disabled');

        $this->assertSame([
            'labels'   => ['Disabled', 'Enabled'],
            'datasets' => [['values' => [8, 5]]],
        ], $namedLabel);
    }

    public function testChartLabelsAndValuesStayAlignedAfterFiltering(): void
    {
        $days = new TimeCollection([
            ['label' => 'Monday', 'value' => 0],
            ['label' => 'Tuesday', 'value' => 4],
            ['label' => 'Wednesday', 'value' => 0.0],
            ['label' => 'Thursday', 'value' => '0.00'],
            ['label' => 'Friday', 'value' => '0.25'],
            ['label' => 'Saturday', 'value' => null],
        ]);

        $chart = $days->withoutZeroValues()->toChart('Visits', fn ($label, $index) => "{$index}. {$label}");

        $this->assertSame(['0. Tuesday', '1. Friday', '2. Saturday'], $chart['labels']);
        $this->assertSame([4, '0.25', null], $chart['datasets'][0]['values']);
    }

    public function testPeriod(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::countByDays($start, $end);

        $this->assertEquals(5, $period->pluck('value')->first());
        $this->assertEquals(8, $period->pluck('value')->last());

        $this->assertEquals($start->toDateString(), $period->pluck('label')->first());
        $this->assertEquals($end->toDateString(), $period->pluck('label')->last());

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    public function testCountByDaysAcrossMidnight(): void
    {
        User::factory()->createMany([
            ['created_at' => '2026-11-17 23:49:00'],
            ['created_at' => '2026-11-18 00:05:00'],
            ['created_at' => '2026-11-18 00:11:00'],
        ]);

        $days = User::countByDays('2026-11-17 23:50:00', '2026-11-18 00:10:00');

        $this->assertSame([
            '2026-11-17' => 0,
            '2026-11-18' => 1,
        ], $days->pluck('value', 'label')->all());
    }

    public function testMaxValuesPeriod(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::maxByDays('id', $start, $end);

        // Stitch selection depends on database and driver
        $this->assertContains($period->pluck('value')->first(), [5, '5']);
        $this->assertContains($period->pluck('value')->last(), [13, '13']);

        $this->assertEquals($start->toDateString(), $period->pluck('label')->first());
        $this->assertEquals($end->toDateString(), $period->pluck('label')->last());

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    public function testMinValuesPeriod(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::minByDays('id', $start, $end);

        // Stitch selection depends on database and driver
        $this->assertContains($period->pluck('value')->first(), [1, '1']);
        $this->assertContains($period->pluck('value')->last(), [6, '6']);

        $this->assertEquals($start->toDateString(), $period->pluck('label')->first());
        $this->assertEquals($end->toDateString(), $period->pluck('label')->last());

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    public function testSumPeriod(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::sumByDays('id', $start, $end);

        $this->assertEquals(15, $period->pluck('value')->first());
        $this->assertEquals(76, $period->pluck('value')->last());

        $this->assertEquals($start->toDateString(), $period->pluck('label')->first());
        $this->assertEquals($end->toDateString(), $period->pluck('label')->last());

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    public function testAvgPeriod(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::averageByDays('id', $start, $end);

        $this->assertEquals(3.0, $period->pluck('value')->first());
        $this->assertEquals(9.5, $period->pluck('value')->last());

        $this->assertEquals($start->toDateString(), $period->pluck('label')->first());
        $this->assertEquals($end->toDateString(), $period->pluck('label')->last());

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    public function testPeriodShowDaysOfWeek(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(6);

        User::factory()->count(5)->create();

        $period = User::sumByDays('id', $start);
        $chart = $period->showDaysOfWeek()->toChart('Users');

        collect([
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday',
        ])->each(function (string $value) use ($chart) {
            $this->assertContains($value, $chart['labels']);
        });

        /* Carbon Language */
        Carbon::setLocale('ru');

        $period = User::sumByDays('id', $start);
        $chart = $period->showDaysOfWeek()->toChart('Users');

        collect([
            'Понедельник',
            'Вторник',
            'Среда',
            'Четверг',
            'Пятница',
            'Суббота',
            'Воскресенье',
        ])->each(function (string $value) use ($chart) {
            $this->assertContains($value, $chart['labels']);
        });
    }

    public function testPeriodWithoutZero(): void
    {
        $current = Carbon::now();
        $start = (clone $current)->subDays(2);
        $end = (clone $current)->subDay();

        User::factory()->count(5)->create([
            'created_at' => $start,
        ]);

        User::factory()->count(8)->create([
            'created_at' => $end,
        ]);

        $period = User::countByDays();
        $period = $period->withoutZeroValues();

        $this->assertCount(2, $period);

        $this->assertSame([
            'labels'   => $period->pluck('label')->toArray(),
            'datasets' => [[
                'name'   => 'Users',
                'values' => $period->pluck('value')->toArray(),
            ]],
        ], $period->toChart('Users'));
    }

    protected function tearDown(): void
    {
        Carbon::setLocale('en');

        parent::tearDown();
    }
}
