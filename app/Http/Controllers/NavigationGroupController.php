<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\NavigationGroup;
use App\Models\NavigationPanel;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NavigationGroupController extends Controller
{
    public function index(): View
    {
        $groups = NavigationGroup::with([
            'panels',
            'roles',
            'departments',
        ])->orderBy('sort_order')->get();
        $panels = NavigationPanel::orderBy('sort_order')->get();
        $roles = Role::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('admin.navigation-groups.index', compact(
            'groups',
            'panels',
            'roles',
            'departments'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGroup($request);

        $group = NavigationGroup::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncGroup($group, $validated);

        return back()->with('success', 'Navigation group created.');
    }

    public function update(
        Request $request,
        NavigationGroup $navigationGroup
    ): RedirectResponse {
        $validated = $this->validateGroup($request, $navigationGroup);

        $navigationGroup->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncGroup($navigationGroup, $validated);

        return back()->with('success', 'Navigation group updated.');
    }

    private function validateGroup(
        Request $request,
        ?NavigationGroup $navigationGroup = null
    ): array {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'alpha_dash',
                'max:100',
                'unique:navigation_groups,slug,' . $navigationGroup?->id,
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'panel_ids' => ['nullable', 'array'],
            'panel_ids.*' => ['integer', 'exists:navigation_panels,id'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
        ]);
    }

    private function syncGroup(
        NavigationGroup $group,
        array $validated
    ): void {
        NavigationPanel::where('navigation_group_id', $group->id)
            ->whereNotIn('id', $validated['panel_ids'] ?? [])
            ->update(['navigation_group_id' => null]);

        NavigationPanel::whereIn('id', $validated['panel_ids'] ?? [])
            ->update(['navigation_group_id' => $group->id]);

        $group->roles()->sync($validated['role_ids'] ?? []);
        $group->departments()->sync($validated['department_ids'] ?? []);
    }
}
