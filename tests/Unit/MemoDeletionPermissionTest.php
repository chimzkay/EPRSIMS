<?php

namespace Tests\Unit;

use App\Models\ApprovalAction;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class MemoDeletionPermissionTest extends TestCase
{
    public function test_requesting_officer_can_delete_before_approval(): void
    {
        $user = new User();
        $user->id = 10;

        $memo = new Memo(['requesting_officer_id' => 10]);
        $memo->setRelation('approvalActions', new Collection([
            new ApprovalAction([
                'decision' => 'Submitted',
                'status' => 'Completed',
            ]),
            new ApprovalAction([
                'decision' => null,
                'status' => 'Pending',
            ]),
        ]));

        $this->assertTrue($memo->canBeDeletedBy($user));
    }

    public function test_memo_cannot_be_deleted_after_an_approval(): void
    {
        $user = new User();
        $user->id = 10;

        $memo = new Memo(['requesting_officer_id' => 10]);
        $memo->setRelation('approvalActions', new Collection([
            new ApprovalAction([
                'decision' => 'Approved',
                'status' => 'Approved',
            ]),
        ]));

        $this->assertFalse($memo->canBeDeletedBy($user));
    }

    public function test_another_user_cannot_delete_the_memo(): void
    {
        $user = new User();
        $user->id = 20;

        $memo = new Memo(['requesting_officer_id' => 10]);
        $memo->setRelation('approvalActions', new Collection());

        $this->assertFalse($memo->canBeDeletedBy($user));
    }
}
