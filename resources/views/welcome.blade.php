<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EWAMS | Zimba Town Council</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 font-sans text-slate-900 antialiased">
    <main class="min-h-screen lg:grid lg:grid-cols-2">
        <section class="flex items-center justify-center bg-white p-6 sm:p-10">
            <img src="{{ asset('images/ewams/ewams-logo.png') }}"
                 alt="EWAMS - Electronic Workflow and Approval Management System"
                 class="max-h-[760px] w-full max-w-2xl object-contain">
        </section>

        <section class="flex items-center bg-[#0B1F4D] px-6 py-14 text-white sm:px-12 lg:px-16">
            <div class="mx-auto max-w-xl">
                <p class="text-sm font-bold uppercase tracking-[0.25em] text-green-400">
                    Zimba Town Council
                </p>
                <h1 class="mt-5 text-4xl font-extrabold leading-tight sm:text-5xl">
                    Digital workflows built for accountable public service.
                </h1>
                <p class="mt-6 text-lg leading-8 text-blue-100">
                    Create requests, attach supporting documents, route approvals and track every government transaction from one secure workspace.
                </p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="rounded-lg bg-green-600 px-6 py-3 text-center font-bold text-white hover:bg-green-700">
                            Open Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg bg-white px-6 py-3 text-center font-bold text-blue-950 hover:bg-blue-50">
                            Sign In
                        </a>
                        @if(Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="rounded-lg border border-green-400 bg-green-600 px-6 py-3 text-center font-bold text-white hover:bg-green-700">
                                New User Registration
                            </a>
                        @endif
                    @endauth
                </div>

                <div class="mt-12 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    @foreach(['Organize', 'Transition', 'Digitize', 'Secure'] as $feature)
                        <div class="rounded-lg border border-blue-700 bg-blue-950/40 px-3 py-4 text-center font-semibold">
                            {{ $feature }}
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </main>
</body>
</html>
