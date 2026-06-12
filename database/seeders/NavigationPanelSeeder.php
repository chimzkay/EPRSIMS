<?php

namespace Database\Seeders;

use App\Models\NavigationPanel;
use App\Models\Role;
use Illuminate\Database\Seeder;

class NavigationPanelSeeder extends Seeder
{
    public function run(): void
    {
        $panels = [
            ['name' => 'Dashboard', 'slug' => 'dashboard', 'sort_order' => 10],
            ['name' => 'Memos', 'slug' => 'memos', 'sort_order' => 20],
            ['name' => 'Purchase Requisitions', 'slug' => 'purchase-requisitions', 'sort_order' => 30],
            ['name' => 'Suppliers', 'slug' => 'suppliers', 'sort_order' => 35],
            ['name' => 'Workflow', 'slug' => 'workflow', 'sort_order' => 40],
            ['name' => 'Stores Inbox', 'slug' => 'stores', 'sort_order' => 50],
            ['name' => 'Fuel Ledger', 'slug' => 'fuel-ledger', 'sort_order' => 52],
            ['name' => 'Asset Register', 'slug' => 'asset-register', 'sort_order' => 54],
            ['name' => 'Acting Officers', 'slug' => 'acting-officers', 'sort_order' => 60],
            ['name' => 'User Administration', 'slug' => 'user-administration', 'sort_order' => 70],
            ['name' => 'Employees', 'slug' => 'employees', 'sort_order' => 80],
            ['name' => 'Navigation Groups', 'slug' => 'navigation-groups', 'sort_order' => 90],
        ];

        foreach ($panels as $panel) {
            NavigationPanel::updateOrCreate(
                ['slug' => $panel['slug']],
                $panel
            );
        }

        $defaults = [
            'System Admin' => array_column($panels, 'slug'),
            'Council Secretary' => ['dashboard', 'memos', 'workflow', 'acting-officers'],
            'Director Finance' => ['dashboard', 'memos', 'workflow', 'acting-officers'],
            'Procurement Officer' => ['dashboard', 'memos', 'purchase-requisitions', 'suppliers', 'workflow'],
            'Stores Officer' => ['dashboard', 'memos', 'workflow', 'stores', 'fuel-ledger', 'asset-register'],
            'Head of Stores' => ['dashboard', 'memos', 'workflow', 'stores', 'fuel-ledger', 'asset-register', 'acting-officers'],
            'HOD' => ['dashboard', 'memos', 'workflow', 'acting-officers'],
            'Finance Officer' => ['dashboard', 'memos', 'workflow'],
            'Internal Auditor' => ['dashboard', 'memos', 'workflow', 'acting-officers'],
            'Assistant Auditor' => ['dashboard', 'memos', 'workflow'],
            'Chief Procurement Officer' => ['dashboard', 'memos', 'purchase-requisitions', 'suppliers', 'workflow', 'acting-officers'],
            'Accounts Officer' => ['dashboard', 'memos', 'workflow'],
            'Requesting Officer' => ['dashboard', 'memos'],
        ];

        foreach ($defaults as $roleName => $slugs) {
            $role = Role::where('name', $roleName)->first();

            if (! $role) {
                continue;
            }

            $panelIds = NavigationPanel::whereIn('slug', $slugs)->pluck('id');
            $role->navigationPanels()->sync($panelIds);
        }
    }
}
