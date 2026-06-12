<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [

            [
                'name' => 'Institutional Management',
                'category' => 'core_council',
                'code' => 'INS',
            ],

            [
                'name' => 'Human Resource & Administration',
                'category' => 'core_council',
                'code' => 'HRA',
            ],

            [
                'name' => 'Finance',
                'category' => 'core_council',
                'code' => 'FIN',
            ],

            [
                'name' => 'Planning',
                'category' => 'core_council',
                'code' => 'PLN',
            ],

            [
                'name' => 'Engineering Services',
                'category' => 'core_council',
                'code' => 'ENG',
            ],

            [
                'name' => 'Health Services',
                'category' => 'core_council',
                'code' => 'HLT',
            ],

            [
                'name' => 'Fisheries, Livestock & Veterinary Services',
                'category' => 'core_council',
                'code' => 'FLV',
            ],

            [
                'name' => 'Community Development',
                'category' => 'core_council',
                'code' => 'CMD',
            ],

            [
                'name' => 'Agriculture',
                'category' => 'core_council',
                'code' => 'AGR',
            ],

            [
                'name' => 'Social Welfare',
                'category' => 'core_council',
                'code' => 'SWD',
            ],

        ];

        foreach ($departments as $department) {

            Department::updateOrCreate(
                ['code' => $department['code']],
                $department
            );
        }
    }
}
