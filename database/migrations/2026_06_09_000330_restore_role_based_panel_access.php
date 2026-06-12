<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('panels_customized', true)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('navigation_panel_user')
                    ->whereColumn(
                        'navigation_panel_user.user_id',
                        'users.id'
                    );
            })
            ->update([
                'panels_customized' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Lost custom assignments cannot be reconstructed safely.
    }
};
