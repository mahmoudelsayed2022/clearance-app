@extends('layouts.app')

@section('title', __('Notifications'))
@section('header', __('Notifications'))
@section('subheader', __('Everything the clearance workflow sent you'))

@section('actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-check2-all me-1"></i> {{ __('Mark all read') }}</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="card">
        <ul class="list-group list-group-flush">
            @forelse ($notifications as $n)
                <li @class(['list-group-item py-3 notification-item', 'is-unread' => ! $n->read_at])>
                    <div class="d-flex gap-3 align-items-start">
                        <i class="bi bi-{{ ($n->data['action_required'] ?? false) ? 'exclamation-circle text-warning' : 'info-circle text-primary' }} fs-5"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ \App\Notifications\WorkflowNotification::text($n->data, 'title', 'Notification') }}</div>
                            <div class="text-body-secondary">{{ \App\Notifications\WorkflowNotification::text($n->data, 'message') }}</div>
                            <div class="small text-body-tertiary mt-1">{{ $n->created_at->translatedFormat('d M Y H:i') }} · {{ $n->created_at->diffForHumans() }}</div>
                        </div>
                        <a href="{{ route('notifications.open', $n->id) }}" class="btn btn-sm {{ $n->read_at ? 'btn-outline-secondary' : 'btn-primary' }} text-nowrap">{{ \App\Notifications\WorkflowNotification::text($n->data, 'action_text', 'Open') }}</a>
                    </div>
                </li>
            @empty
                <li class="list-group-item text-center text-body-secondary py-5"><i class="bi bi-bell-slash fs-2 d-block mb-2"></i>{{ __('No notifications yet.') }}</li>
            @endforelse
        </ul>
        @if ($notifications->hasPages())<div class="card-footer bg-white">{{ $notifications->links() }}</div>@endif
    </div>
@endsection
