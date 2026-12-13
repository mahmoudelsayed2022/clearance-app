@php($other = app()->getLocale() === 'ar' ? 'en' : 'ar')
<a href="{{ route('locale.switch', $other) }}" class="btn {{ $class ?? 'btn-light' }}" lang="{{ $other }}" title="{{ $other === 'ar' ? 'التبديل إلى العربية' : 'Switch to English' }}">
    <i class="bi bi-translate me-1"></i>{{ $other === 'ar' ? 'العربية' : 'English' }}
</a>
