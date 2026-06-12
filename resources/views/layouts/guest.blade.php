<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>EWAMS | Zimba Town Council</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen bg-slate-100 lg:grid lg:grid-cols-2">
            <section class="hidden bg-[#0B1F4D] p-10 text-white lg:flex lg:flex-col lg:justify-between">
                <a href="{{ url('/') }}"
                   class="inline-flex w-fit items-center rounded-full border border-blue-300/30 bg-white/10 px-4 py-2 text-sm font-semibold">
                    Zimba Town Council
                </a>

                <div class="mx-auto max-w-xl text-center">
                    <div class="overflow-hidden rounded-3xl bg-white p-5 shadow-2xl">
                        <img src="{{ asset('images/ewams/ewams-logo.png') }}"
                             alt="EWAMS - Electronic Workflow and Approval Management System"
                             class="mx-auto max-h-[480px] w-full object-contain">
                    </div>
                    <p class="mt-7 text-lg leading-8 text-blue-100">
                        Securely create, route, approve and monitor institutional requests from one accountable digital workspace.
                    </p>
                </div>

                <p class="text-sm text-blue-200">
                    From paper to purpose. From files to future.
                </p>
            </section>

            <div class="flex min-h-screen flex-col">
                <main class="flex flex-1 items-center justify-center px-5 py-10 sm:px-10">
                    <div class="w-full max-w-lg">
                        <a href="{{ url('/') }}"
                           class="mx-auto mb-7 block w-52 lg:hidden">
                            <img src="{{ asset('images/ewams/ewams-logo.png') }}"
                                 alt="EWAMS"
                                 class="w-full rounded-2xl bg-white p-2 shadow">
                        </a>

                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-xl sm:p-9">
                            {{ $slot }}
                        </div>
                    </div>
                </main>

                @include('components.system-footer')
            </div>
        </div>
    </body>
</html>
