<x-guest-layout>
    <div class="mb-7">
        <p class="text-sm font-bold uppercase tracking-[0.2em] text-blue-700">
            Secure Access
        </p>
        <h1 class="mt-2 text-3xl font-extrabold text-slate-900">
            Sign in to EWAMS
        </h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">
            Access government workflows, approvals, procurement, finance and stores records.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email Address" />
            <x-text-input id="email"
                          class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 focus:border-blue-700 focus:ring-blue-700"
                          type="email"
                          name="email"
                          :value="old('email')"
                          required
                          autofocus
                          autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password"
                          class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 focus:border-blue-700 focus:ring-blue-700"
                          type="password"
                          name="password"
                          required
                          autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me"
                       type="checkbox"
                       class="rounded border-slate-300 text-blue-700 shadow-sm focus:ring-blue-700"
                       name="remember">
                <span class="ms-2 text-sm text-slate-600">Remember me</span>
            </label>

            @if(Route::has('password.request'))
                <a class="text-sm font-semibold text-blue-700 hover:text-blue-900"
                   href="{{ route('password.request') }}">
                    Forgot your password?
                </a>
            @endif
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-800 px-5 py-3 font-bold text-white shadow hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-2">
            Sign In
        </button>
    </form>

    @if(Route::has('register'))
        <div class="mt-7 rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-center">
            <h2 class="font-bold text-emerald-950">New EWAMS User?</h2>
            <p class="mt-1 text-sm text-emerald-800">
                Register an account for System Administrator approval.
            </p>
            <a href="{{ route('register') }}"
               class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-emerald-700 px-5 py-3 font-bold text-white hover:bg-emerald-800">
                New User Registration
            </a>
        </div>
    @endif
</x-guest-layout>
