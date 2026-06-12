<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\NavigationGroup;
use App\Models\NavigationPanel;
use App\Models\Role;
use Illuminate\Database\Seeder;

class NavigationGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            [
                'name' => 'General',
                'slug' => 'general',
                'sort_order' => 10,
                'panels' => [
                    'dashboard' => 'dashboard',
                    'memos' => 'memos.index',
                ],
                'roles' => Role::pluck('name')->all(),
                'departments' => Department::pluck('name')->all(),
            ],
            [
                'name' => 'Procurement',
                'slug' => 'procurement',
                'sort_order' => 20,
                'panels' => [
                    'purchase-requisitions' => 'purchase-requisitions.index',
                    'suppliers' => 'suppliers.index',
                ],
                'roles' => [
                    'System Admin',
                    'Chief Procurement Officer',
                    'Procurement Officer',
                ],
                'departments' => [],
            ],
            [
                'name' => 'Workflow',
                'slug' => 'workflow',
                'sort_order' => 30,
                'panels' => ['workflow' => null],
                'roles' => [
                    'System Admin',
                    'Council Secretary',
                    'Director Finance',
                    'Chief Procurement Officer',
                    'Procurement Officer',
                    'HOD',
                    'Finance Officer',
                    'Internal Auditor',
                    'Assistant Auditor',
                    'Accounts Officer',
                    'Head of Stores',
                    'Stores Officer',
                ],
                'departments' => [],
            ],
            [
                'name' => 'Stores',
                'slug' => 'stores',
                'sort_order' => 40,
                'panels' => [
                    'stores' => 'stores.index',
                    'fuel-ledger' => 'fuel-ledger.index',
                    'asset-register' => 'asset-register.index',
                ],
                'roles' => ['System Admin', 'Head of Stores', 'Stores Officer'],
                'departments' => [],
            ],
            [
                'name' => 'Acting Appointments',
                'slug' => 'acting-appointments',
                'sort_order' => 50,
                'panels' => [
                    'acting-officers' => 'admin.acting-assignments.index',
                ],
                'roles' => [
                    'System Admin',
                    'Council Secretary',
                    'Director Finance',
                    'Chief Procurement Officer',
                    'Head of Stores',
                    'HOD',
                    'Internal Auditor',
                ],
                'departments' => [],
            ],
            [
                'name' => 'System Administration',
                'slug' => 'system-administration',
                'sort_order' => 60,
                'panels' => [
                    'user-administration' => 'admin.users.index',
                    'employees' => 'admin.employees.index',
                    'navigation-groups' => 'admin.navigation-groups.index',
                ],
                'roles' => ['System Admin'],
                'departments' => [],
            ],
        ];

        foreach ($groups as $groupData) {
            $group = NavigationGroup::updateOrCreate(
                ['slug' => $groupData['slug']],
                [
                    'name' => $groupData['name'],
                    'sort_order' => $groupData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($groupData['panels'] as $panelSlug => $routeName) {
                NavigationPanel::where('slug', $panelSlug)->update([
                    'navigation_group_id' => $group->id,
                    'route_name' => $routeName,
                ]);
            }

            $group->roles()->sync(
                Role::whereIn('name', $groupData['roles'])->pluck('id')
            );
            $group->departments()->sync(
                Department::whereIn('name', $groupData['departments'])->pluck('id')
            );
        }
    }
}
