{{-- Read-only answers of a department task (latest cycle). Expects $task (items.responses loaded) and $shown(callable). --}}
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>{{ __('Item') }}</th><th>{{ __('Status') }}</th><th>{{ __('Note') }}</th></tr></thead>
        <tbody>
            @foreach ($task->items as $item)
                @php($answer = $shown($item))
                <tr @class(['table-danger' => $answer?->status === \App\Enums\ItemStatus::IssueFound])>
                    <td>{{ $item->label }} @unless ($item->is_mandatory)<span class="small text-body-secondary">{{ __('(optional)') }}</span>@endunless</td>
                    <td><x-item-status-badge :status="$answer?->status ?? \App\Enums\ItemStatus::Pending" /></td>
                    <td class="small">{{ $answer?->note }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
