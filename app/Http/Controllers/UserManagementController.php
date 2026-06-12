<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\NavigationPanel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        $users = User::with([
            'role.navigationPanels',
            'department',
            'navigationPanels',
        ])
            ->orderBy('name')
            ->paginate(25);
        $roles = Role::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $panels = NavigationPanel::with('group')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('admin.users.index', compact(
            'users',
            'roles',
            'departments',
            'panels'
        ));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation' => ['nullable', 'string', 'max:150'],
            'is_approved' => ['nullable', 'boolean'],
            'panel_ids' => ['nullable', 'array'],
            'panel_ids.*' => ['integer', 'exists:navigation_panels,id'],
        ]);

        if ($request->user()->is($user)) {
            $adminRoleId = Role::where('name', 'System Admin')->value('id');
            abort_unless((int) $validated['role_id'] === $adminRoleId, 422);
            abort_unless($request->boolean('is_approved'), 422);
        }

        $isApproved = $request->boolean('is_approved');
        $selectedRole = Role::findOrFail($validated['role_id']);
        $panelIds = collect($validated['panel_ids'] ?? []);

        if ($selectedRole->name !== 'System Admin') {
            $adminPanelId = NavigationPanel::where(
                'slug',
                'user-administration'
            )->value('id');
            $panelIds = $panelIds->reject(
                fn ($panelId) => (int) $panelId === (int) $adminPanelId
            );
        }

        $user->update([
            'role_id' => $validated['role_id'],
            'department_id' => $validated['department_id'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'is_approved' => $isApproved,
            'approved_at' => $isApproved
                ? ($user->approved_at ?? now())
                : null,
            'approved_by' => $isApproved
                ? ($user->approved_by ?? $request->user()->id)
                : null,
            'panels_customized' => true,
        ]);

        $user->navigationPanels()->sync($panelIds);

        return back()->with(
            'success',
            $isApproved
                ? 'User approved and access updated successfully.'
                : 'User access updated. The account remains pending.'
        );
    }
}
