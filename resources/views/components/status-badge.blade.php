@props(['status'])

<span {{ $attributes->class(['badge rounded-pill', "bg-{$status->color()}-subtle text-{$status->color()}-emphasis border border-{$status->color()}-subtle"]) }}>
    {{ $status->label() }}
</span>
