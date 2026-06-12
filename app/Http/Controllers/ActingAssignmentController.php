<?php

namespace App\Http\Controllers;

use App\Models\ActingAssignment;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ActingAssignmentController extends Controller
{
    private const APPOINTABLE_ROLES = [
        'Council Secretary',
        'Director Finance',
        'HOD',
        'Chief Procurement Officer',
        'Head of Stores',
        'Internal Auditor',
    ];

    public function index(Request $request): View
    {
        abort_unless(
            $request->user()->isSystemAdmin()
                || $request->user()->canDelegateAuthority(),
            403
        );

        $assignments = ActingAssignment::with([
            'substantiveUser',
            'actingUser',
        ])->latest()->paginate(20);

        $users = User::with('role')->orderBy('name')->get();
        $roles = Role::whereIn('name', self::APPOINTABLE_ROLES)
            ->orderBy('name')
            ->get();

        return view('admin.acting-assignments.index', compact(
            'assignments',
            'users',
            'roles'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->isSystemAdmin()
                || $request->user()->canDelegateAuthority(),
            403
        );

        $validated = $request->validate([
            'role_name' => ['required', 'string', 'exists:roles,name'],
            'substantive_user_id' => ['nullable', 'exists:users,id'],
            'acting_user_id' => ['required', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        abort_unless(in_array(
            $validated['role_name'],
            self::APPOINTABLE_ROLES,
            true
        ), 422);

        if (! $request->user()->isSystemAdmin()) {
            abort_unless(
                $request->user()->hasEffectiveRole($validated['role_name']),
                403
            );
            $validated['substantive_user_id'] = $request->user()->id;
        }

        if (empty($validated['substantive_user_id'])) {
            throw ValidationException::withMessages([
                'substantive_user_id' => 'Select the substantive officer being covered.',
            ]);
        }

        $substantiveUser = User::findOrFail($validated['substantive_user_id']);

        if (! $substantiveUser->hasRole($validated['role_name'])) {
            throw ValidationException::withMessages([
                'substantive_user_id' => 'The substantive officer does not hold the selected role.',
            ]);
        }

        if (
            (int) $validated['substantive_user_id']
            === (int) $validated['acting_user_id']
        ) {
            throw ValidationException::withMessages([
                'acting_user_id' => 'The acting officer must be a different user.',
            ]);
        }

        $actingUser = User::with('role')
            ->findOrFail($validated['acting_user_id']);
        $eligibleActingRoles = User::actingOfficerRolesFor(
            $validated['role_name']
        );

        if (
            $eligibleActingRoles !== []
            && ! in_array(
                $actingUser->role?->name,
                $eligibleActingRoles,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'acting_user_id' => 'Only a '
                    . implode(' or ', $eligibleActingRoles)
                    . ' may act as ' . $validated['role_name'] . '.',
            ]);
        }

        $overlapExists = ActingAssignment::where('role_name', $validated['role_name'])
            ->where('substantive_user_id', $validated['substantive_user_id'])
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $validated['end_date'])
            ->whereDate('end_date', '>=', $validated['start_date'])
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'start_date' => 'An active acting appointment already overlaps this period.',
            ]);
        }

        $assignment = ActingAssignment::create($validated + ['is_active' => true]);

        SystemNotification::create([
            'user_id' => $assignment->acting_user_id,
            'title' => 'Acting Appointment',
            'message' => 'You have been appointed to act as '
                . $assignment->role_name . ' from '
                . $assignment->start_date->format('d M Y') . ' to '
                . $assignment->end_date->format('d M Y') . '.',
            'category' => SystemNotification::CATEGORY_SYSTEM,
        ]);

        return back()->with('success', 'Acting officer appointed successfully.');
    }

    public function deactivate(
        Request $request,
        ActingAssignment $actingAssignment
    ): RedirectResponse {
        abort_unless(
            $request->user()->isSystemAdmin()
                || $actingAssignment->substantive_user_id === $request->user()->id,
            403
        );

        $actingAssignment->update(['is_active' => false]);

        return back()->with('success', 'Acting appointment deactivated.');
    }
}
