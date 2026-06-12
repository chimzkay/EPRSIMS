<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>EWAMS</title>

    <!-- Tailwind -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

</head>

<body class="bg-white font-sans antialiased">

    <!-- Sidebar -->
    @include('partials.navigation')

    <!-- Main Content Area -->
    <div class="ml-64 min-h-screen flex flex-col">

        <!-- Top Bar -->
        @include('components.top-bar')

        <!-- Page Content -->
        <main class="ewams-content p-6 flex-1">

            @yield('content')

        </main>

        @include('components.system-footer')

    </div>

    <script>
        lucide.createIcons();
    </script>
    @stack('scripts')
</body>

</html>
