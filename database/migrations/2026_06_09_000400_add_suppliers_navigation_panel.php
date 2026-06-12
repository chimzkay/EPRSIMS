<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $groupId = DB::table('navigation_groups')
            ->where('slug', 'procurement')
            ->value('id');

        DB::table('navigation_panels')->updateOrInsert(
            ['slug' => 'suppliers'],
            [
                'name' => 'Suppliers',
                'route_name' => 'suppliers.index',
                'navigation_group_id' => $groupId,
                'sort_order' => 35,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $panelId = DB::table('navigation_panels')
            ->where('slug', 'suppliers')
            ->value('id');
        $roleIds = DB::table('roles')
            ->whereIn('name', [
                'System Admin',
                'Chief Procurement Officer',
                'Procurement Officer',
            ])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('navigation_panel_role')->updateOrInsert([
                'navigation_panel_id' => $panelId,
                'role_id' => $roleId,
            ]);
        }
    }

    public function down(): void
    {
        $panelId = DB::table('navigation_panels')
            ->where('slug', 'suppliers')
            ->value('id');

        if ($panelId) {
            DB::table('navigation_panel_role')
                ->where('navigation_panel_id', $panelId)
                ->delete();
            DB::table('navigation_panels')->where('id', $panelId)->delete();
        }
    }
};
