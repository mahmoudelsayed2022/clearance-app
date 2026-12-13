@props(['status'])

<span {{ $attributes->class(['badge rounded-pill', "bg-{$status->color()}-subtle text-{$status->color()}-emphasis border border-{$status->color()}-subtle"]) }}>
    <i class="bi bi-{{ $status->icon() }} me-1"></i>{{ $status->label() }}
</span>
