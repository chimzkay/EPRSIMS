<?php

namespace Tests\Unit;

use App\Models\ApprovalAction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ProcessingDelegationRulesTest extends TestCase
{
    /**
     * @dataProvider processingRoleProvider
     */
    public function test_heads_can_only_assign_the_expected_processing_role(
        string $headRole,
        string $delegateRole
    ): void {
        $head = $this->userWithEffectiveRole($headRole);
        $delegate = new User();
        $delegate->setRelation('role', new Role(['name' => $delegateRole]));
        $action = new ApprovalAction(['role_required' => $headRole]);

        $this->assertTrue($head->canDelegateApprovalTo($action, $delegate));
    }

    public function test_head_cannot_assign_an_unrelated_role(): void
    {
        $head = $this->userWithEffectiveRole('Director Finance');
        $delegate = new User();
        $delegate->setRelation(
            'role',
            new Role(['name' => 'Procurement Officer'])
        );
        $action = new ApprovalAction([
            'role_required' => 'Director Finance',
        ]);

        $this->assertFalse($head->canDelegateApprovalTo($action, $delegate));
    }

    public function test_hod_can_assign_any_officer_in_the_same_department_unit(): void
    {
        $hod = $this->userWithEffectiveRole('HOD');
        $hod->department_id = 10;
        $hod->department_unit_id = 20;

        $officer = new User([
            'department_id' => 10,
            'department_unit_id' => 20,
        ]);
        $officer->setRelation('role', new Role(['name' => 'Finance Officer']));

        $action = new ApprovalAction(['role_required' => 'HOD']);

        $this->assertTrue($hod->canDelegateApprovalTo($action, $officer));
    }

    public function test_hod_cannot_assign_an_officer_in_another_unit(): void
    {
        $hod = $this->userWithEffectiveRole('HOD');
        $hod->department_id = 10;
        $hod->department_unit_id = 20;

        $officer = new User([
            'department_id' => 10,
            'department_unit_id' => 21,
        ]);
        $officer->setRelation('role', new Role(['name' => 'Requesting Officer']));

        $action = new ApprovalAction(['role_required' => 'HOD']);

        $this->assertFalse($hod->canDelegateApprovalTo($action, $officer));
    }

    public function test_internal_auditor_can_assign_any_officer_in_the_same_unit(): void
    {
        $auditor = $this->userWithEffectiveRole('Internal Auditor');
        $auditor->department_id = 30;
        $auditor->department_unit_id = 40;

        $officer = new User([
            'department_id' => 30,
            'department_unit_id' => 40,
        ]);
        $officer->setRelation('role', new Role(['name' => 'Requesting Officer']));

        $action = new ApprovalAction(['role_required' => 'Internal Auditor']);

        $this->assertTrue(
            $auditor->canDelegateApprovalTo($action, $officer)
        );
    }

    public function test_cpo_can_only_assign_procurement_officers_in_the_same_unit(): void
    {
        $cpo = $this->userWithEffectiveRole('Chief Procurement Officer');
        $cpo->department_id = 50;
        $cpo->department_unit_id = 60;

        $procurementOfficer = new User([
            'department_id' => 50,
            'department_unit_id' => 60,
        ]);
        $procurementOfficer->setRelation(
            'role',
            new Role(['name' => 'Procurement Officer'])
        );

        $otherOfficer = new User([
            'department_id' => 50,
            'department_unit_id' => 60,
        ]);
        $otherOfficer->setRelation(
            'role',
            new Role(['name' => 'Requesting Officer'])
        );

        $action = new ApprovalAction([
            'role_required' => 'Chief Procurement Officer',
        ]);

        $this->assertTrue(
            $cpo->canDelegateApprovalTo($action, $procurementOfficer)
        );
        $this->assertFalse(
            $cpo->canDelegateApprovalTo($action, $otherOfficer)
        );
    }

    public function test_director_finance_can_assign_accounts_officers(): void
    {
        $director = $this->userWithEffectiveRole('Director Finance');
        $accountsOfficer = new User();
        $accountsOfficer->setRelation(
            'role',
            new Role(['name' => 'Accounts Officer'])
        );
        $action = new ApprovalAction([
            'role_required' => 'Director Finance',
        ]);

        $this->assertTrue(
            $director->canDelegateApprovalTo($action, $accountsOfficer)
        );
    }

    public function test_only_finance_officers_can_act_as_director_finance(): void
    {
        $this->assertSame(
            ['Finance Officer'],
            User::actingOfficerRolesFor('Director Finance')
        );
        $this->assertNotContains(
            'Accounts Officer',
            User::actingOfficerRolesFor('Director Finance')
        );
    }

    public static function processingRoleProvider(): array
    {
        return [
            ['Chief Procurement Officer', 'Procurement Officer'],
            ['Director Finance', 'Finance Officer'],
            ['Head of Stores', 'Stores Officer'],
        ];
    }

    private function userWithEffectiveRole(string $roleName): User
    {
        $user = new class extends User
        {
            public string $testEffectiveRole;

            public function effectiveRoleNames(): Collection
            {
                return collect([$this->testEffectiveRole]);
            }
        };
        $user->testEffectiveRole = $roleName;

        return $user;
    }
}
