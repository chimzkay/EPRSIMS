<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [

            [
                'name' => 'System Admin',
                'description' => 'ERP Technical Administrator',
            ],

            [
                'name' => 'Council Secretary',
                'description' => 'Principal Officer',
            ],

            [
                'name' => 'Director Finance',
                'description' => 'Finance Director',
            ],

            [
                'name' => 'Procurement Officer',
                'description' => 'Procurement Workflow Officer',
            ],

            [
                'name' => 'Stores Officer',
                'description' => 'Inventory & Stores Officer',
            ],

            [
                'name' => 'Head of Stores',
                'description' => 'Head of Stores and Inventory',
            ],

            [
                'name' => 'HOD',
                'description' => 'Head of Department',
            ],

            [
                'name' => 'Finance Officer',
                'description' => 'Finance Operations Officer',
            ],

            [
                'name' => 'Internal Auditor',
                'description' => 'Internal Audit and Pre-Audit Officer',
            ],

            [
                'name' => 'Assistant Auditor',
                'description' => 'Supports Internal Audit and receives delegated audit assignments',
            ],

            [
                'name' => 'Chief Procurement Officer',
                'description' => 'Head of Procurement',
            ],

            [
                'name' => 'Accounts Officer',
                'description' => 'Payment Processing Officer',
            ],

            [
                'name' => 'Requesting Officer',
                'description' => 'Initiates and manages own requests',
            ],

        ];

        foreach ($roles as $role) {

            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
