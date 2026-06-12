<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('EWAMS_ADMIN_EMAIL');
        $password = env('EWAMS_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn(
                'Admin user not seeded. Set EWAMS_ADMIN_EMAIL and EWAMS_ADMIN_PASSWORD.'
            );

            return;
        }

        $role = Role::where(
            'name',
            'System Admin'
        )->first();

        $department = Department::where(
            'name',
            'Institutional Management'
        )->first();

        User::updateOrCreate(

            [
                'email' => $email,
            ],

            [

                'name' => env('EWAMS_ADMIN_NAME', 'EWAMS Administrator'),

                'password' => bcrypt($password),
                'is_approved' => true,
                'approved_at' => now(),

                'role_id' => $role?->id,

                'department_id' => $department?->id,

                'government_grade' => 'LGSS10',

                'erp_level' => 5,

                'designation' => 'System Administrator',

            ]
        );
    }
}
