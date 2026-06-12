<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('signature_type')->default('system')
                ->after('designation');
            $table->longText('signature_data')->nullable()
                ->after('signature_type');
        });

        DB::table('users')
            ->select(['id', 'name'])
            ->orderBy('id')
            ->each(function ($user) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'signature_type' => 'system',
                        'signature_data' => $this->dummySignature($user->name),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['signature_type', 'signature_data']);
        });
    }

    private function dummySignature(string $name): string
    {
        $safeName = htmlspecialchars(
            trim($name) !== '' ? trim($name) : 'EWAMS User',
            ENT_QUOTES | ENT_XML1,
            'UTF-8'
        );
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="480" height="140" viewBox="0 0 480 140">
  <rect width="480" height="140" fill="white" fill-opacity="0"/>
  <text x="20" y="86" fill="#172554" font-size="42" font-family="cursive" font-style="italic">{$safeName}</text>
  <path d="M18 104 C120 118, 260 92, 455 108" fill="none" stroke="#172554" stroke-width="3" stroke-linecap="round"/>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
};
