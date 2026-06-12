@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="rounded-lg bg-white p-6 shadow">
        <h1 class="text-2xl font-bold text-gray-900">Navigation Groups</h1>
        <p class="mt-1 text-sm text-gray-500">
            Bundle panels and grant each bundle to selected roles and departments.
        </p>

        @if(session('success'))
            <div class="mt-4 rounded bg-green-100 px-4 py-3 text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mt-4 rounded bg-red-100 px-4 py-3 text-red-800">
                {{ $errors->first() }}
            </div>
        @endif
    </div>

    @foreach($groups as $group)
        <form action="{{ route('admin.navigation-groups.update', $group) }}"
              method="POST"
              class="rounded-lg bg-white p-6 shadow">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <input name="name"
                       value="{{ $group->name }}"
                       class="rounded border-gray-300"
                       required>
                <input name="slug"
                       value="{{ $group->slug }}"
                       class="rounded border-gray-300"
                       required>
                <input type="number"
                       name="sort_order"
                       value="{{ $group->sort_order }}"
                       min="0"
                       class="rounded border-gray-300">
                <label class="flex items-center gap-2 rounded border px-3 py-2">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           @checked($group->is_active)>
                    Active
                </label>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <h3 class="mb-2 font-semibold">Panels</h3>
                    <div class="space-y-2">
                        @foreach($panels as $panel)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox"
                                       name="panel_ids[]"
                                       value="{{ $panel->id }}"
                                       @checked($group->panels->contains($panel->id))>
                                {{ $panel->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h3 class="mb-2 font-semibold">Roles</h3>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach($roles as $role)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox"
                                       name="role_ids[]"
                                       value="{{ $role->id }}"
                                       @checked($group->roles->contains($role->id))>
                                {{ $role->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h3 class="mb-2 font-semibold">Departments</h3>
                    <div class="space-y-2">
                        @foreach($departments as $department)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox"
                                       name="department_ids[]"
                                       value="{{ $department->id }}"
                                       @checked($group->departments->contains($department->id))>
                                {{ $department->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="mt-5 rounded bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">
                Save Group
            </button>
        </form>
    @endforeach

    <form action="{{ route('admin.navigation-groups.store') }}"
          method="POST"
          class="rounded-lg border-2 border-dashed border-gray-300 bg-white p-6">
        @csrf
        <h2 class="mb-4 text-xl font-bold">Create Navigation Group</h2>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <input name="name" placeholder="Group name" class="rounded border-gray-300" required>
            <input name="slug" placeholder="group-slug" class="rounded border-gray-300" required>
            <input type="number" name="sort_order" value="100" min="0" class="rounded border-gray-300">
            <label class="flex items-center gap-2 rounded border px-3 py-2">
                <input type="checkbox" name="is_active" value="1" checked>
                Active
            </label>
        </div>

        <p class="mt-3 text-sm text-gray-500">
            Create the group first, then use its edit card to assign panels, roles, and departments.
        </p>

        <button type="submit"
                class="mt-4 rounded bg-gray-800 px-4 py-2 font-semibold text-white">
            Create Group
        </button>
    </form>
</div>
@endsection
