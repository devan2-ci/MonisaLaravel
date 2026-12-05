<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
</head>

<body>

    <div
        class="page"
        x-data="{ mobileSidebarOpen: false, sidebarCollapsed: false }"
        :class="{ 'sidebar-collapsed': sidebarCollapsed }"
        @keydown.escape.window="mobileSidebarOpen = false"
    >

        <x-sidebar />
        <div
            class="sidebar-backdrop"
            x-cloak
            x-show="mobileSidebarOpen"
            @click="mobileSidebarOpen = false"
            aria-hidden="true"
        ></div>

        <div class="page-wrapper">

            <x-navbar />

            <main class="page-body">
                <div class="container-xl">
                    @yield('content')
                </div>
            </main>

        </div>

    </div>

</body>

</html>
