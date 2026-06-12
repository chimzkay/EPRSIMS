@extends('layouts.app')

@section('content')
<div class="rounded-lg bg-white p-6 shadow">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">User Access Management</h1>
        <p class="mt-1 text-sm text-gray-500">
            Approve registrations and assign each user's role, department, and navigation panels.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">User</th>
                    <th class="px-4 py-3 text-left">Role and Department</th>
                    <th class="px-4 py-3 text-left">Designation</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($users as $managedUser)
                    <tr>
                        <td class="px-4 py-4">
                            <div class="font-semibold">{{ $managedUser->name }}</div>
                            <div class="text-sm text-gray-500">{{ $managedUser->email }}</div>
                            <div class="mt-1 text-xs font-semibold {{ $managedUser->is_approved ? 'text-green-700' : 'text-amber-700' }}">
                                {{ $managedUser->is_approved ? 'Approved' : 'Pending approval' }}
                            </div>
                        </td>
                        <td colspan="3" class="px-4 py-4">
                            <form action="{{ route('admin.users.update', $managedUser) }}"
                                  method="POST"
                                  class="grid grid-cols-1 items-start gap-3 md:grid-cols-4">
                                @csrf
                                @method('PATCH')

                                <select name="role_id" class="rounded border-gray-300" required>
                                    <option value="">Select role</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}"
                                            @selected($managedUser->role_id === $role->id)>
                                            {{ $role->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="department_id" class="rounded border-gray-300">
                                    <option value="">No department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}"
                                            @selected($managedUser->department_id === $department->id)>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <input type="text"
                                       name="designation"
                                       value="{{ $managedUser->designation }}"
                                       placeholder="Designation"
                                       class="rounded border-gray-300">

                                <label class="flex items-center gap-2 rounded border border-gray-200 px-3 py-2">
                                    <input type="checkbox"
                                           name="is_approved"
                                           value="1"
                                           @checked($managedUser->is_approved)
                                           class="rounded border-gray-300 text-blue-600">
                                    <span class="text-sm font-semibold">Approved</span>
                                </label>

                                <div class="md:col-span-4">
                                    <p class="mb-2 text-sm font-semibold text-gray-700">
                                        Accessible panels
                                    </p>
                                    <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
                                        @php
                                            $selectedPanels = $managedUser->panels_customized
                                                ? $managedUser->navigationPanels->pluck('id')
                                                : $managedUser->role?->navigationPanels?->pluck('id') ?? collect();
                                        @endphp
                                        @foreach($panels as $panel)
                                            <label class="flex items-center gap-2 rounded border border-gray-200 px-3 py-2 text-sm">
                                                <input type="checkbox"
                                                       name="panel_ids[]"
                                                       value="{{ $panel->id }}"
                                                       @checked($selectedPanels->contains($panel->id))
                                                       class="rounded border-gray-300 text-blue-600">
                                                {{ $panel->name }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <button type="submit"
                                        class="rounded bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700 md:col-span-4">
                                    Save Approval and Access
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
</div>
@endsection
