<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Division I', 'code' => 'DIV-I'],
            ['name' => 'Division II', 'code' => 'DIV-II'],
            ['name' => 'Division III', 'code' => 'DIV-III'],
            ['name' => 'Division IV', 'code' => 'DIV-IV'],
        ] as $division) {
            Division::updateOrCreate(
                ['code' => $division['code']],
                $division + ['is_active' => true]
            );
        }
    }
}
