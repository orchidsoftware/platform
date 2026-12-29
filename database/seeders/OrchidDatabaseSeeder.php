<?php

namespace Orchid\Platform\Database\Seeders;

use Illuminate\Database\Seeder;

class OrchidDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * php artisan db:seed --class="Orchid\Platform\Database\Seeders\OrchidDatabaseSeeder"
     *
     * run another class
     * php artisan db:seed --class="Orchid\Platform\Database\Seeders\UsersTableSeeder"
     *
     * @return void
     */
    public function run(): void
    {
        $this->call([
            // AttachmentsTableSeeder::class,
            // UsersTableSeeder::class,
            // RolesTableSeeder::class,
            // SettingsTableSeeder::class,
        ]);
    }
}
