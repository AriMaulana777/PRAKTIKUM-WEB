<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            BranchSeeder::class,
            UserSeeder::class,
            ServiceSeeder::class,
            BranchServicePriceSeeder::class,
            PaymentMethodSeeder::class,
            CustomerSeeder::class,
        ]);
    }
}
