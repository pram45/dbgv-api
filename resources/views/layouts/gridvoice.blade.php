
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | GridVoice</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('page-styles')
</head>
<body class="gv-body font-sans antialiased">
    <a class="gv-skip" href="#main-content">Skip to content</a>
    <div class="gv-shell" id="gv-shell">
        @include('components.gridvoice.sidebar')
        <div class="gv-workspace min-w-0">
            @include('components.gridvoice.navbar')
            <main id="main-content" class="gv-main">@yield('content')</main>
            <footer class="gv-footer">GridVoice Database</footer>
        </div>
        <button type="button" class="gv-overlay" id="gv-overlay" aria-label="Close navigation" hidden></button>
    </div>
    <dialog id="gv-logout" class="gv-dialog">
        <h2>Sign out?</h2>
        <p class="mt-2 text-stone-600">Are you sure you want to sign out?</p>
        <div class="flex justify-end gap-2 mt-6">
            <button type="button" class="gv-secondary" data-close-dialog>Cancel</button>
            <button type="button" class="gv-primary" data-confirm-logout>Sign out</button>
        </div>
    </dialog>
    <div id="gv-toast" class="gv-toast" role="status" hidden></div>
    <form id="gv-logout-form" method="POST" action="{{ route('logout') }}" hidden>
        @csrf
    </form>
    @stack('page-scripts')
</body>
</html>
