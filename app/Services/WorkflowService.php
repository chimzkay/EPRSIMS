<?php

namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\Memo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkflowService
{
    public function moduleForMemo(Memo $memo): string
    {
        $memoType = mb_strtolower(trim($memo->memo_type));

        foreach (config('ewams.modules', []) as $moduleKey => $module) {
            $types = collect($module['memo_types'] ?? [])
                ->map(fn ($type) => mb_strtolower(trim($type)));

            if ($types->contains($memoType)) {
                return $moduleKey;
            }
        }

        return match (strtoupper((string) $memo->path_type)) {
            'PATH_B', 'PAYMENT' => 'administrative_payments',
            'PATH_C', 'PROCUREMENT' => 'procurement',
            default => 'non_payment_administrative',
        };
    }

    public function templateForMemo(Memo $memo): array
    {
        $moduleKey = $this->moduleForMemo($memo);
        $module = config("ewams.modules.{$moduleKey}", []);

        return [
            'key' => $moduleKey,
            'name' => $module['name'] ?? 'EWAMS Workflow',
            'roles' => $module['workflow'] ?? [],
            'completion_label' => $module['completion_label'] ?? 'Completed',
        ];
    }

    public function startMemoWorkflow(Memo|int $memo): Collection
    {
        $memo = $memo instanceof Memo ? $memo : Memo::findOrFail($memo);

        $existing = ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->orderBy('step_order')
            ->get();

        if ($existing->isNotEmpty()) {
            return $existing;
        }

        return $this->createMemoStages($memo, 0);
    }

    public function restartMemoWorkflow(Memo $memo): Collection
    {
        return DB::transaction(function () use ($memo) {
            ApprovalAction::where('module_type', 'memo')
                ->where('module_id', $memo->id)
                ->whereIn('status', ['Pending', 'Waiting'])
                ->update([
                    'status' => 'Cancelled',
                    'decision' => 'Superseded by resubmission',
                ]);

            $nextStep = (int) ApprovalAction::where('module_type', 'memo')
                ->where('module_id', $memo->id)
                ->max('step_order') + 1;

            return $this->createMemoStages($memo, $nextStep);
        });
    }

    private function createMemoStages(Memo $memo, int $firstStep): Collection
    {
        $roles = $this->templateForMemo($memo)['roles'];

        return collect($roles)->values()->map(
            function ($role, $index) use ($memo, $firstStep) {
                $step = $firstStep + $index;
                $isRequester = $index === 0 && $role === 'Requesting Officer';

                $attributes = [
                    'module_type' => 'memo',
                    'module_id' => $memo->id,
                    'step_order' => $step,
                    'role_required' => $role,
                    'assigned_to' => $isRequester ? $memo->requesting_officer_id : null,
                    'user_id' => $isRequester ? $memo->requesting_officer_id : null,
                    'decision' => $isRequester ? 'Submitted' : null,
                    'status' => $isRequester ? 'Completed' : ($index === 1 ? 'Pending' : 'Waiting'),
                    'comment' => $isRequester ? 'Request submitted into the EWAMS workflow.' : null,
                ];

                if ($isRequester) {
                    $attributes['action_time'] = now();
                }

                return ApprovalAction::create($attributes);
            }
        );
    }

    public function advanceMemo(Memo $memo, ApprovalAction $completedAction): ?ApprovalAction
    {
        $nextAction = ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->where('step_order', '>', $completedAction->step_order)
            ->whereIn('status', ['Waiting', 'Pending'])
            ->orderBy('step_order')
            ->first();

        if (! $nextAction) {
            $nextAction = $this->appendMissingTemplateSteps($memo, $completedAction);
        }

        if ($nextAction) {
            $nextAction->update(['status' => 'Pending']);
        }

        return $nextAction;
    }

    public function completionLabel(Memo $memo): string
    {
        return $this->templateForMemo($memo)['completion_label'];
    }

    private function appendMissingTemplateSteps(
        Memo $memo,
        ApprovalAction $completedAction
    ): ?ApprovalAction {
        $roles = $this->templateForMemo($memo)['roles'];
        $currentIndex = (int) $completedAction->step_order;

        if (($roles[$currentIndex] ?? null) !== $completedAction->role_required) {
            $matchedIndex = array_search(
                $completedAction->role_required,
                $roles,
                true
            );
            $currentIndex = $matchedIndex === false ? $currentIndex : $matchedIndex;
        }

        foreach (array_slice($roles, $currentIndex + 1, null, true) as $step => $role) {
            ApprovalAction::firstOrCreate(
                [
                    'module_type' => 'memo',
                    'module_id' => $memo->id,
                    'step_order' => $step,
                ],
                [
                    'role_required' => $role,
                    'status' => $step === $currentIndex + 1 ? 'Pending' : 'Waiting',
                ]
            );
        }

        return ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->where('step_order', '>', $completedAction->step_order)
            ->whereIn('status', ['Waiting', 'Pending'])
            ->orderBy('step_order')
            ->first();
    }
}
