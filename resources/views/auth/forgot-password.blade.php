@extends('layouts.guest')

@section('title', __('Forgot password'))

@section('content')
    <h2 class="h5 mb-1">{{ __('Reset your password') }}</h2>
    <p class="text-body-secondary small mb-4">{{ __('Enter your email and we will send you a reset link.') }}</p>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">{{ __('Send reset link') }}</button>
        <div class="text-center"><a href="{{ route('login') }}" class="small">{{ __('Back to sign in') }}</a></div>
    </form>
@endsection
