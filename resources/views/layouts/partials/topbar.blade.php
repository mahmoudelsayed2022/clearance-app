<header class="app-topbar d-flex align-items-center justify-content-between px-3 px-lg-4 sticky-top">
    <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open menu">
        <i class="bi bi-list"></i>
    </button>

    <div class="d-none d-lg-block text-body-secondary small">
        Employee Clearance Management
    </div>

    <div class="d-flex align-items-center gap-3">
        {{-- Notification bell arrives with T17. --}}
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
                <li><a class="dropdown-item" href="{{ route('profile.password') }}"><i class="bi bi-key me-2"></i>Change password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
