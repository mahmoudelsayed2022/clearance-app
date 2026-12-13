<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Access denied') }} · {{ __(config('app.name')) }}</title>
    @vite([app()->getLocale() === 'ar' ? 'resources/scss/app-rtl.scss' : 'resources/scss/app.scss'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="text-center" style="max-width: 420px;">
        <i class="bi bi-shield-lock display-4 text-danger"></i>
        <h1 class="h4 mt-3">{{ __('Access denied') }}</h1>
        <p class="text-body-secondary">{{ __('Your role does not allow you to open this page. If you think this is wrong, contact the system administrator.') }}</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary">{{ __('Back to dashboard') }}</a>
    </div>
</body>
</html>
