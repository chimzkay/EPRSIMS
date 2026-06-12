@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="rounded-lg bg-white p-6 shadow">
        <h1 class="text-2xl font-bold text-gray-900">Acting Officers</h1>
        <p class="mt-1 text-sm text-gray-500">
            Appoint temporary role authority for a defined period.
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

        <form action="{{ route('admin.acting-assignments.store') }}"
              method="POST"
              class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
            @csrf

            <select name="role_name" id="acting-role"
                    class="rounded border-gray-300" required>
                <option value="">Role being covered</option>
                @foreach($roles as $role)
                    @if(auth()->user()->isSystemAdmin() || auth()->user()->hasEffectiveRole($role->name))
                        <option value="{{ $role->name }}">{{ $role->name }}</option>
                    @endif
                @endforeach
            </select>

            @if(auth()->user()->isSystemAdmin())
                <select name="substantive_user_id" class="rounded border-gray-300" required>
                    <option value="">Select substantive officer</option>
                    @foreach($users as $assignmentUser)
                        <option value="{{ $assignmentUser->id }}">
                            {{ $assignmentUser->name }} - {{ $assignmentUser->role?->name ?? 'No role' }}
                        </option>
                    @endforeach
                </select>
            @endif

            <select name="acting_user_id" id="acting-user"
                    class="rounded border-gray-300" required>
                <option value="">Select acting officer</option>
                @foreach($users as $assignmentUser)
                    <option value="{{ $assignmentUser->id }}"
                            data-role="{{ $assignmentUser->role?->name }}">
                        {{ $assignmentUser->name }} - {{ $assignmentUser->role?->name ?? 'No role' }}
                    </option>
                @endforeach
            </select>
            <p id="acting-user-help"
               class="hidden text-sm text-blue-700 md:col-span-2">
                Acting Director Finance is restricted to Finance Officers.
            </p>

            <input type="date" name="start_date" class="rounded border-gray-300" required>
            <input type="date" name="end_date" class="rounded border-gray-300" required>

            <textarea name="reason"
                      rows="3"
                      class="rounded border-gray-300 md:col-span-2"
                      placeholder="Reason for acting appointment"
                      required></textarea>

            <button type="submit"
                    class="rounded bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700 md:col-span-2">
                Appoint Acting Officer
            </button>
        </form>
    </div>

    <div class="rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-xl font-bold">Appointment History</h2>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">Acting Officer</th>
                        <th class="px-4 py-3 text-left">Period</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($assignments as $assignment)
                        <tr>
                            <td class="px-4 py-4">{{ $assignment->role_name }}</td>
                            <td class="px-4 py-4">
                                {{ $assignment->actingUser?->name }}
                                <div class="text-xs text-gray-500">
                                    For {{ $assignment->substantiveUser?->name ?? 'vacant office' }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                {{ $assignment->start_date->format('d M Y') }}
                                to {{ $assignment->end_date->format('d M Y') }}
                            </td>
                            <td class="px-4 py-4">
                                {{ $assignment->is_active ? 'Active' : 'Inactive' }}
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if($assignment->is_active
                                    && (auth()->user()->isSystemAdmin()
                                        || $assignment->substantive_user_id === auth()->id()))
                                    <form action="{{ route('admin.acting-assignments.deactivate', $assignment) }}"
                                          method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-red-700 hover:underline">
                                            Deactivate
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                No acting appointments found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $assignments->links() }}</div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('acting-role');
    const userSelect = document.getElementById('acting-user');
    const help = document.getElementById('acting-user-help');

    const filterActingUsers = () => {
        const financeOnly = roleSelect.value === 'Director Finance';
        help.classList.toggle('hidden', !financeOnly);

        Array.from(userSelect.options).forEach((option, index) => {
            if (index === 0) return;
            option.hidden = financeOnly
                && option.dataset.role !== 'Finance Officer';
        });

        if (
            financeOnly
            && userSelect.selectedOptions[0]?.dataset.role !== 'Finance Officer'
        ) {
            userSelect.value = '';
        }
    };

    roleSelect.addEventListener('change', filterActingUsers);
    filterActingUsers();
});
</script>
@endsection
