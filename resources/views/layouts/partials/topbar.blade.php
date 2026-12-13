<header class="app-topbar d-flex align-items-center justify-content-between px-3 px-lg-4 sticky-top">
    <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="{{ __('Open menu') }}">
        <i class="bi bi-list"></i>
    </button>

    <div class="d-none d-lg-block text-body-secondary small">
        {{ __('Employee Clearance Management') }}
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        @include('layouts.partials.language-switch')
        <div class="dropdown">
            <button class="btn btn-light position-relative notification-bell" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="{{ __('Notifications') }}{{ $unreadCount ? ', '.__(':count unread', ['count' => $unreadCount]) : '' }}">
                <i class="bi bi-bell fs-5"></i>
                @if ($unreadCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow p-0 notification-menu">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <span class="fw-semibold">{{ __('Notifications') }}</span>
                    @if ($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">{{ __('Mark all read') }}</button>
                        </form>
                    @endif
                </div>
                @forelse ($latestNotifications as $n)
                    <a href="{{ route('notifications.open', $n->id) }}" @class(['dropdown-item notification-item py-2', 'is-unread' => ! $n->read_at])>
                        <div class="d-flex gap-2">
                            <i class="bi bi-{{ ($n->data['action_required'] ?? false) ? 'exclamation-circle text-warning' : 'info-circle text-primary' }} mt-1"></i>
                            <div class="text-wrap">
                                <div class="fw-semibold small">{{ \App\Notifications\WorkflowNotification::text($n->data, 'title', 'Notification') }}</div>
                                <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit(\App\Notifications\WorkflowNotification::text($n->data, 'message'), 110) }}</div>
                                <div class="small text-body-tertiary">{{ $n->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="text-center text-body-secondary small py-4"><i class="bi bi-bell-slash d-block fs-4 mb-1"></i>{{ __('No notifications yet') }}</div>
                @endforelse
                <a href="{{ route('notifications.index') }}" class="dropdown-item text-center small py-2 border-top">{{ __('See all notifications') }}</a>
            </div>
        </div>
        <div class="dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                <i class="bi bi-chevron-down small"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><h6 class="dropdown-header">{{ auth()->user()->email }}</h6></li>
                <li class="px-3 pb-2 d-flex flex-wrap gap-1">
                    @foreach (auth()->user()->getRoleNames() as $role)
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">{{ $role }}</span>
                    @endforeach
                </li>
                <li><a class="dropdown-item" href="{{ route('profile.password') }}"><i class="bi bi-key me-2"></i>{{ __('Change password') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Sign out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
