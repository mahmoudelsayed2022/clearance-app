<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-label="{{ __('Main navigation') }}">
    <div class="brand d-flex align-items-center justify-content-between px-3">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <i class="bi bi-shield-check fs-4"></i>
            <span>{{ __(config('app.name')) }}</span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="{{ __('Close') }}"></button>
    </div>

    <nav class="py-2 overflow-auto">
        @foreach ($navigation as $section)
            @if ($section['heading'])
                <div class="nav-heading">{{ __($section['heading']) }}</div>
            @endif
            <ul class="nav flex-column">
                @foreach ($section['items'] as $item)
                    <li class="nav-item">
                        <a href="{{ $item['url'] }}" @class(['nav-link', 'active' => $item['is_active']]) @if ($item['is_active']) aria-current="page" @endif>
                            <i class="bi bi-{{ $item['icon'] }}"></i>
                            <span>{{ __($item['label']) }}</span>
                            @if ($item['count'] > 0)
                                <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>
