<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ __(config('app.name')) }}</title>
    @vite([app()->getLocale() === 'ar' ? 'resources/scss/app-rtl.scss' : 'resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<div class="auth-wrapper d-flex align-items-center justify-content-center p-3">
    <div class="auth-card">
        <div class="text-center text-white mb-4">
            <i class="bi bi-shield-check display-5"></i>
            <h1 class="h4 mt-2 mb-0">{{ __(config('app.name')) }}</h1>
            <div class="small opacity-75">{{ __('Employee Clearance Management') }}</div>
            @include('layouts.partials.language-switch', ['class' => 'btn-outline-light btn-sm mt-3'])
        </div>
        <div class="card shadow border-0">
            <div class="card-body p-4">
                @yield('content')
            </div>
        </div>
    </div>
</div>
</body>
</html>
