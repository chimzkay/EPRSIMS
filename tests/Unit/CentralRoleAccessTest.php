<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CentralRoleAccessTest extends TestCase
{
    public function test_central_service_roles_have_council_wide_access(): void
    {
        $roles = [
            'Director Finance',
            'Finance Officer',
            'Accounts Officer',
            'Chief Procurement Officer',
            'Procurement Officer',
            'Stores Officer',
        ];

        foreach ($roles as $roleName) {
            $user = new class extends User
            {
                public string $testEffectiveRole;

                public function effectiveRoleNames(): Collection
                {
                    return collect([$this->testEffectiveRole]);
                }
            };
            $user->testEffectiveRole = $roleName;

            $this->assertTrue(
                $user->canViewAllTransactions(),
                $roleName . ' should receive requests from all departments.'
            );
            $this->assertFalse($user->ownTransactionsOnly());
        }
    }

    public function test_hod_remains_department_scoped(): void
    {
        $user = new class extends User
        {
            public function effectiveRoleNames(): Collection
            {
                return collect(['HOD']);
            }
        };

        $this->assertFalse($user->canViewAllTransactions());
        $this->assertTrue($user->canViewDepartmentTransactions());
    }
}
