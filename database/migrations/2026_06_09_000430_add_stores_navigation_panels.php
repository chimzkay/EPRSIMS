<?php

use App\Models\NavigationGroup;
use App\Models\NavigationPanel;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $group = NavigationGroup::updateOrCreate(
            ['slug' => 'stores'],
            [
                'name' => 'Stores',
                'sort_order' => 40,
                'is_active' => true,
            ]
        );

        $panels = [
            'stores' => ['Stores Inbox', 'stores.index', 50],
            'fuel-ledger' => ['Fuel Ledger', 'fuel-ledger.index', 52],
            'asset-register' => ['Asset Register', 'asset-register.index', 54],
        ];

        foreach ($panels as $slug => [$name, $route, $order]) {
            $panel = NavigationPanel::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'route_name' => $route,
                    'navigation_group_id' => $group->id,
                    'sort_order' => $order,
                    'is_active' => true,
                ]
            );

            $panel->roles()->syncWithoutDetaching(
                Role::whereIn('name', [
                    'System Admin',
                    'Head of Stores',
                    'Stores Officer',
                ])->pluck('id')
            );
        }

        $group->roles()->syncWithoutDetaching(
            Role::whereIn('name', [
                'System Admin',
                'Head of Stores',
                'Stores Officer',
            ])->pluck('id')
        );
    }

    public function down(): void
    {
        NavigationPanel::whereIn('slug', [
            'fuel-ledger',
            'asset-register',
        ])->delete();

        NavigationPanel::where('slug', 'stores')->update([
            'name' => 'Stores',
            'route_name' => null,
        ]);
    }
};
