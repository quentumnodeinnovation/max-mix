<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — REDYON</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    @stack('styles')
</head>
<body>
    <div class="app-shell">
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        @include('layouts.partials.sidebar')

        <div class="main-wrapper">
            @include('layouts.partials.header')

            @yield('sub_header')

            <main class="main-content">
                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    <!-- Global Modern Toast Container -->
    <div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- Server Flash & Validation Notifications Payload -->
    <script id="serverNotificationPayload" type="application/json">
        {!! json_encode([
            'success' => session('success'),
            'error' => session('error'),
            'errors' => $errors->all(),
            'errorMap' => $errors->toArray()
        ]) !!}
    </script>

    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
    @stack('scripts')
</body>
</html>
