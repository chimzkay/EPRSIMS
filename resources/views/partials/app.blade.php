<nav class="fixed top-0 left-0 z-50 w-64 h-screen bg-[#0B1F4D] text-white shadow-2xl">

    <!-- Logo Area -->
    <div class="h-20 border-b border-blue-900 flex items-center px-6">

        <div>

            <h1 class="text-2xl font-extrabold tracking-wide">
                E-PRSIMS
            </h1>

            <p class="text-xs text-gray-300">
                Procurement & Stores ERP
            </p>

        </div>

    </div>

    <!-- Navigation -->
    <div class="p-4 overflow-y-auto h-[calc(100vh-140px)]">

        <!-- Dashboard -->
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-700 hover:bg-blue-800 transition mb-6 shadow-md">

            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>

            <span class="font-medium">
                Dashboard
            </span>

        </a>

        <!-- PROCUREMENT -->
        <div x-data="{ open: true }" class="mb-4">

            <button @click="open = !open"
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-blue-900 transition">

                <div class="flex items-center gap-3">

                    <i data-lucide="shopping-bag" class="w-5 h-5"></i>

                    <span class="font-semibold">
                        PROCUREMENT
                    </span>

                </div>

                <i data-lucide="chevron-down" class="w-4 h-4"></i>

            </button>

            <div x-show="open" x-transition class="mt-2 ml-6 space-y-2">

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Memos
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Purchase Requisitions
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Purchase Orders
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Suppliers
                </a>

            </div>

        </div>

        <!-- WORKFLOW -->
        <div x-data="{ open: true }" class="mb-4">

            <button @click="open = !open"
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-blue-900 transition">

                <div class="flex items-center gap-3">

                    <i data-lucide="git-pull-request" class="w-5 h-5"></i>

                    <span class="font-semibold">
                        WORKFLOW
                    </span>

                </div>

                <i data-lucide="chevron-down" class="w-4 h-4"></i>

            </button>

            <div x-show="open" x-transition class="mt-2 ml-6 space-y-2">

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Pending Approvals
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Workflow Monitoring
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Procurement Queue
                </a>

            </div>

        </div>

        <!-- FINANCE -->
        <div x-data="{ open: true }" class="mb-4">

            <button @click="open = !open"
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-blue-900 transition">

                <div class="flex items-center gap-3">

                    <i data-lucide="landmark" class="w-5 h-5"></i>

                    <span class="font-semibold">
                        FINANCE
                    </span>

                </div>

                <i data-lucide="chevron-down" class="w-4 h-4"></i>

            </button>

            <div x-show="open" x-transition class="mt-2 ml-6 space-y-2">

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Finance Holds
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Audit Queue
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Treasury
                </a>

            </div>

        </div>

        <!-- STORES -->
        <div x-data="{ open: true }" class="mb-4">

            <button @click="open = !open"
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-blue-900 transition">

                <div class="flex items-center gap-3">

                    <i data-lucide="package" class="w-5 h-5"></i>

                    <span class="font-semibold">
                        STORES
                    </span>

                </div>

                <i data-lucide="chevron-down" class="w-4 h-4"></i>

            </button>

            <div x-show="open" x-transition class="mt-2 ml-6 space-y-2">

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Inventory
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    GRN
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    BIN Cards
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Fuel Ledger
                </a>

            </div>

        </div>

        <!-- ADMINISTRATION -->
        <div x-data="{ open: true }" class="mb-4">

            <button @click="open = !open"
                    class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-blue-900 transition">

                <div class="flex items-center gap-3">

                    <i data-lucide="shield-check" class="w-5 h-5"></i>

                    <span class="font-semibold">
                        ADMINISTRATION
                    </span>

                </div>

                <i data-lucide="chevron-down" class="w-4 h-4"></i>

            </button>

            <div x-show="open" x-transition class="mt-2 ml-6 space-y-2">

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Users
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Roles
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Departments
                </a>

                <a href="#" class="block px-4 py-2 rounded-lg hover:bg-blue-800">
                    Employees
                </a>

            </div>

        </div>

    </div>

    <!-- Footer -->
    <div class="absolute bottom-0 left-0 w-full border-t border-blue-900 p-4 bg-[#081733]">

        <div class="mb-3">

            <p class="font-semibold text-sm">
                {{ Auth::user()->name }}
            </p>

            <p class="text-xs text-gray-300">
                {{ optional(Auth::user()->role)->name }}
            </p>

        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                    class="w-full bg-red-600 hover:bg-red-700 border-b-4 border-red-900 active:translate-y-0.5 active:border-b-2 transition px-4 py-2 rounded-xl font-semibold">

                Logout

            </button>

        </form>

    </div>

</nav>