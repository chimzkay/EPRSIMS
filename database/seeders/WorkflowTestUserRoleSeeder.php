<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class WorkflowTestUserRoleSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('EWAMS_TEST_USER_PASSWORD');

        if (! $password) {
            $this->command?->warn(
                'Workflow test users not seeded. Set EWAMS_TEST_USER_PASSWORD.'
            );

            return;
        }

        $assignments = [
            'finofficer@test.com' => ['Finance Officer', 'Finance Officer'],
            'officer@test.com' => ['Requesting Officer', 'Requesting Officer'],
            'hod@test.com' => ['Head of Department', 'HOD'],
            'csecretary@test.com' => ['Council Secretary', 'Council Secretary'],
            'procurement@test.com' => ['Procurement Officer', 'Procurement Officer'],
            'auditor@test.com' => ['Internal Auditor', 'Internal Auditor'],
            'dfinance@test.com' => ['Director Finance', 'Director Finance'],
            'accounts@test.com' => ['Accounts Officer', 'Accounts Officer'],
            'stores@test.com' => ['Stores Officer', 'Stores Officer'],
        ];

        $roleNames = collect($assignments)->pluck(1);
        $roleIds = Role::whereIn('name', $roleNames)
            ->pluck('id', 'name');

        foreach ($assignments as $email => [$name, $roleName]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => bcrypt($password),
                    'is_approved' => true,
                    'approved_at' => now(),
                ]
            )->update([
                'role_id' => $roleIds->get($roleName),
                'is_approved' => true,
                'approved_at' => now(),
            ]);
        }
    }
}
