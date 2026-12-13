@extends('layouts.app')

@section('title', $department->label)
@section('header', $department->label)
@section('subheader', __('Department details and the items it clears'))

@section('content')
    <form method="POST" action="{{ route('admin.departments.update', $department) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.departments._details')
    </form>

    <section class="card form-section mb-4">
        <div class="card-header form-section-header justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <span class="form-section-step">2</span>
                <div>
                    <div class="fw-semibold">{{ __('Clearance items') }}</div>
                    <div class="small text-body-secondary">{{ __('Drag') }} <i class="bi bi-grip-vertical"></i> {{ __('to change the order departments see them in') }}</div>
                </div>
            </div>
            @can('items.manage')
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#itemModal" data-item-mode="create">
                    <i class="bi bi-plus-lg me-1"></i> {{ __('Add item') }}
                </button>
            @endcan
        </div>

        @if ($department->items->isEmpty())
            <div class="card-body text-center text-body-secondary py-5">
                <i class="bi bi-list-check fs-2 d-block mb-2"></i> {{ __('No items yet. Add the first one.') }}
            </div>
        @else
            <ul class="list-group list-group-flush" id="itemList" data-reorder-url="{{ route('admin.departments.items.reorder', $department) }}">
                @foreach ($department->items as $item)
                    <li class="list-group-item d-flex align-items-center gap-3 py-3 {{ $item->is_active ? '' : 'bg-body-tertiary' }}" data-id="{{ $item->id }}">
                        <i class="bi bi-grip-vertical text-body-secondary drag-handle" title="{{ __('Drag to reorder') }}" role="button"></i>
                        <div class="flex-grow-1">
                            <div @class(['fw-semibold', 'text-decoration-line-through text-body-secondary' => ! $item->is_active])>{{ $item->name }}@if ($item->name_ar) <span class="fw-normal text-body-secondary" lang="ar">· {{ $item->name_ar }}</span>@endif</div>
                            @if ($item->description)
                                <div class="small text-body-secondary">{{ $item->description }}</div>
                            @endif
                        </div>
                        @if ($item->is_mandatory)
                            <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">{{ __('Mandatory') }}</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">{{ __('Optional') }}</span>
                        @endif
                        @unless ($item->is_active)
                            <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                        @endunless
                        @can('items.manage')
                            <div class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}"
                                        data-bs-toggle="modal" data-bs-target="#itemModal" data-item-mode="edit"
                                        data-action="{{ route('admin.departments.items.update', [$department, $item]) }}"
                                        data-name="{{ $item->name }}" data-name-ar="{{ $item->name_ar }}" data-description="{{ $item->description }}"
                                        data-mandatory="{{ $item->is_mandatory ? 1 : 0 }}" data-active="{{ $item->is_active ? 1 : 0 }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.departments.items.toggle-active', [$department, $item]) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    @if ($item->is_active)
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Deactivate') }}" data-confirm="Deactivate &quot;{{ $item->name }}&quot;? It will not appear on new requests."><i class="bi bi-eye-slash"></i></button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('Activate') }}"><i class="bi bi-eye"></i></button>
                                    @endif
                                </form>
                            </div>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @can('items.manage')
        <div class="modal fade" id="itemModal" tabindex="-1" aria-labelledby="itemModalTitle" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" class="modal-content" id="itemForm" action="{{ route('admin.departments.items.store', $department) }}" data-store-action="{{ route('admin.departments.items.store', $department) }}" novalidate>
                    @csrf
                    <input type="hidden" name="_method" value="POST" id="itemMethod">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="itemModalTitle">{{ __('Add item') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="item_name" class="form-label">{{ __('Item name (English)') }} <span class="text-danger">*</span></label>
                            <input id="item_name" name="name" maxlength="150" dir="ltr" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="item_name_ar" class="form-label">{{ __('Item name (Arabic)') }}</label>
                            <input id="item_name_ar" name="name_ar" maxlength="150" dir="rtl" lang="ar" class="form-control @error('name_ar') is-invalid @enderror" value="{{ old('name_ar') }}">
                            @error('name_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="item_description" class="form-label">{{ __('Description') }}</label>
                            <textarea id="item_description" name="description" rows="2" maxlength="500" class="form-control">{{ old('description') }}</textarea>
                        </div>
                        <input type="hidden" name="is_mandatory" value="0">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="item_mandatory" name="is_mandatory" value="1" checked>
                            <label class="form-check-label" for="item_mandatory">{{ __('Mandatory — must be reviewed before the department can submit') }}</label>
                        </div>
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="item_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="item_active">{{ __('Active') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ __('Save item') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
<script type="module">
    const modal = document.getElementById('itemModal');
    if (modal) {
        const form = document.getElementById('itemForm');
        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return; // reopened after a validation error: keep old values
            const editing = trigger.dataset.itemMode === 'edit';
            document.getElementById('itemModalTitle').textContent = editing ? @js(__('Edit item')) : @js(__('Add item'));
            form.action = editing ? trigger.dataset.action : form.dataset.storeAction;
            document.getElementById('itemMethod').value = editing ? 'PUT' : 'POST';
            document.getElementById('item_name').value = editing ? trigger.dataset.name : '';
            document.getElementById('item_name_ar').value = editing ? (trigger.dataset.nameAr || '') : '';
            document.getElementById('item_description').value = editing ? (trigger.dataset.description || '') : '';
            document.getElementById('item_mandatory').checked = editing ? trigger.dataset.mandatory === '1' : true;
            document.getElementById('item_active').checked = editing ? trigger.dataset.active === '1' : true;
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        });

        @if ($errors->has('name'))
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        @endif
    }

    const list = document.getElementById('itemList');
    if (list && window.Sortable) {
        window.Sortable.create(list, {
            handle: '.drag-handle',
            animation: 150,
            onEnd: async () => {
                const ids = [...list.querySelectorAll('[data-id]')].map((li) => li.dataset.id);
                const response = await fetch(list.dataset.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ items: ids }),
                });
                window.showToast(response.ok ? @js(__('Order saved.')) : @js(__('Could not save the new order. Reload and try again.')), response.ok ? 'success' : 'danger');
            },
        });
    }
</script>
@endpush
