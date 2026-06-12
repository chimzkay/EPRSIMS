@php
    $navigationGroups = Auth::user()->accessibleNavigationGroups();
@endphp

<nav class="fixed left-0 top-0 z-40 h-screen w-64 bg-[#0B1F4D] text-white shadow-2xl">

    <div class="flex h-36 items-center justify-center border-b border-blue-900 bg-white p-2">
        <a href="{{ route('dashboard') }}" class="block h-full w-full">
            <img src="{{ asset('images/ewams/ewams-logo.png') }}"
                 alt="EWAMS - Electronic Workflow and Approval Management System"
                 class="h-full w-full object-contain">
        </a>
    </div>

    <div class="h-[calc(100vh-216px)] overflow-y-auto px-4 py-6">
        @foreach($navigationGroups as $group)
            <div class="mb-6">
                <p class="mb-3 text-xs uppercase text-gray-300">
                    {{ $group->name }}
                </p>

                <div class="space-y-2">
                    @foreach($group->panels->where('slug', '!=', 'memos') as $panel)
                        @php
                            $href = $panel->route_name && Route::has($panel->route_name)
                                ? route($panel->route_name)
                                : '#';
                            $isActive = $panel->route_name
                                && request()->routeIs($panel->route_name);
                        @endphp

                        <a href="{{ $href }}"
                           @class([
                               'block rounded-lg px-4 py-2 transition hover:bg-blue-800',
                               'bg-blue-700' => $isActive,
                           ])>
                            {{ $panel->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="absolute bottom-0 left-0 w-full border-t border-blue-900 bg-blue-950 p-4">
        <div class="mb-3">
            <p class="font-semibold">{{ Auth::user()->name }}</p>
            <p class="text-sm text-gray-300">
                {{ optional(Auth::user()->role)->name }}
            </p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700">
                Logout
            </button>
        </form>
    </div>

</nav>
