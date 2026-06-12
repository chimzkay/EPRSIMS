<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([

            DepartmentSeeder::class,

            RoleSeeder::class,

            AllowanceTypeSeeder::class,

            DivisionSeeder::class,

            DistrictSeeder::class,

            BankSeeder::class,

            AdminUserSeeder::class,

            NavigationPanelSeeder::class,

            NavigationGroupSeeder::class,

        ]);
    }
}
