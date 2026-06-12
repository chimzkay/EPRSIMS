<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $groupId = DB::table('navigation_groups')
            ->where('slug', 'system-administration')
            ->value('id');

        $panelId = DB::table('navigation_panels')->insertGetId([
            'navigation_group_id' => $groupId,
            'name' => 'Employees',
            'slug' => 'employees',
            'route_name' => 'admin.employees.index',
            'description' => 'Manage individual and bulk employee records.',
            'sort_order' => 80,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleId = DB::table('roles')
            ->where('name', 'System Admin')
            ->value('id');

        if ($roleId) {
            DB::table('navigation_panel_role')->insertOrIgnore([
                'navigation_panel_id' => $panelId,
                'role_id' => $roleId,
            ]);
        }
    }

    public function down(): void
    {
        $panelId = DB::table('navigation_panels')
            ->where('slug', 'employees')
            ->value('id');

        if ($panelId) {
            DB::table('navigation_panel_role')
                ->where('navigation_panel_id', $panelId)
                ->delete();
            DB::table('navigation_panel_user')
                ->where('navigation_panel_id', $panelId)
                ->delete();
            DB::table('navigation_panels')->where('id', $panelId)->delete();
        }
    }
};
