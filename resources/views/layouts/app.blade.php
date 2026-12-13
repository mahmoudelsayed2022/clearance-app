<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ __(config('app.name')) }}</title>
    @vite([app()->getLocale() === 'ar' ? 'resources/scss/app-rtl.scss' : 'resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="app-shell">
    @include('layouts.partials.sidebar')

    <div class="app-main d-flex flex-column min-vh-100">
        @include('layouts.partials.topbar')

        <main class="flex-grow-1 p-3 p-lg-4">
            @include('layouts.partials.flash')

            @hasSection('header')
                <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                        <h1 class="mb-0">@yield('header')</h1>
                        @hasSection('subheader')
                            <div class="text-body-secondary small mt-1">@yield('subheader')</div>
                        @endif
                    </div>
                    <div class="d-flex gap-2">@yield('actions')</div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 small text-body-secondary border-top bg-white">
            {{ __(config('app.name')) }} &middot; {{ now()->year }}
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
