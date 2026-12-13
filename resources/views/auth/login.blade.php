@extends('layouts.guest')

@section('title', __('Sign in'))

@section('content')
    <h2 class="h5 mb-1">{{ __('Sign in') }}</h2>
    <p class="text-body-secondary small mb-4">{{ __('Use the account your administrator created for you.') }}</p>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label small" for="remember">{{ __('Remember me') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">{{ __('Forgot password?') }}</a>
        </div>

        <button type="submit" class="btn btn-primary w-100">{{ __('Sign in') }}</button>
    </form>
@endsection
