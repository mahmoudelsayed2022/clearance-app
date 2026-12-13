@extends('layouts.app')

@section('title', __('Change password'))
@section('header', __('Change password'))

@section('content')
    @if (session('status') === 'password-updated')
        <div class="alert alert-success">{{ __('Your password has been changed.') }}</div>
    @endif

    <div class="card" style="max-width: 560px;">
        <div class="card-body">
            <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label">{{ __('Current password') }}</label>
                    <input id="current_password" type="password" name="current_password"
                           class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" required autocomplete="current-password">
                    @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('New password') }}</label>
                    <input id="password" type="password" name="password"
                           class="form-control @error('password', 'updatePassword') is-invalid @enderror" required autocomplete="new-password">
                    @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">{{ __('Confirm new password') }}</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary">{{ __('Update password') }}</button>
            </form>
        </div>
    </div>
@endsection
