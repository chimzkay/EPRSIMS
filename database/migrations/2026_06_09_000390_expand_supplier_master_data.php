<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach ([
            'ICT & Telecommunications',
            'Office Supplies',
            'Construction & Works',
            'Vehicle & Transport',
            'Fuel & Lubricants',
            'Professional Services',
            'Hospitality & Events',
            'Health & Safety',
            'Utilities',
            'General Suppliers',
        ] as $category) {
            DB::table('supplier_categories')->insert([
                'name' => $category,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('pacra_number')->nullable()->after('tpin');
            $table->string('zppa_registration_number')->nullable()
                ->after('pacra_number');
            $table->foreignId('supplier_category_id')->nullable()
                ->after('zppa_registration_number')
                ->constrained('supplier_categories')
                ->nullOnDelete();
            $table->string('subcategory')->nullable()
                ->after('supplier_category_id');
            $table->text('physical_address')->nullable()
                ->after('contact_person');
            $table->string('status')->default('Active')
                ->after('physical_address');
            $table->date('expiry_date')->nullable()->after('status');
            $table->foreignId('bank_id')->nullable()
                ->after('expiry_date')
                ->constrained('banks')
                ->nullOnDelete();
            $table->foreignId('bank_branch_id')->nullable()
                ->after('bank_id')
                ->constrained('bank_branches')
                ->nullOnDelete();
            $table->string('bank_name')->nullable()
                ->after('bank_branch_id');
            $table->string('bank_branch_name')->nullable()
                ->after('bank_name');
            $table->string('bank_account_name')->nullable()
                ->after('bank_branch_name');
            $table->string('bank_account_number')->nullable()
                ->after('bank_account_name');
            $table->string('bank_sort_code')->nullable()
                ->after('bank_account_number');
        });

        DB::table('suppliers')->update([
            'physical_address' => DB::raw('address'),
            'status' => DB::raw(
                "CASE WHEN is_active = 1 THEN 'Active' ELSE 'Blacklisted' END"
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_category_id');
            $table->dropConstrainedForeignId('bank_id');
            $table->dropConstrainedForeignId('bank_branch_id');
            $table->dropColumn([
                'pacra_number',
                'zppa_registration_number',
                'subcategory',
                'physical_address',
                'status',
                'expiry_date',
                'bank_name',
                'bank_branch_name',
                'bank_account_name',
                'bank_account_number',
                'bank_sort_code',
            ]);
        });

        Schema::dropIfExists('supplier_categories');
    }
};
