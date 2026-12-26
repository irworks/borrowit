@props(['item' => null, 'itemStack' => null])
@php($formId = 'item-' . ($item->id ?? 0))
<tr>
    <td class="text-muted">
        {{ $item->id ?? '' }}

        <form method="post" id="{{ $formId }}"
              action="{{ empty($item) ? route('items.store', ['itemStack' => $itemStack]) : route('items.update', ['itemStack' => $itemStack, 'item' => $item]) }}"
        >
            @csrf
            @if(!empty($item))
                @method('PATCH')
            @endif
            <input type="hidden" name="item_stack_id" value="{{ $itemStack->id ?? '' }}">
        </form>
    </td>
    <td class="item-name-cell">
        <label class="visually-hidden" for="{{ $formId }}-name">@lang('item.name')</label>
        <input class="form-control" type="text" id="{{ $formId }}-name" name="name" form="{{ $formId }}"
               value="{{ $item->name ?? '' }}" placeholder="@if(empty($item))@lang('item.new')@else@lang('item.name')@endif" @if(!empty($item)) required @endif>

        @if(empty($item))
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <div class="input-group input-group-sm" style="width: 9.5rem">
                    <span class="input-group-text">@lang('item.quantity')</span>
                    <input class="form-control" type="number" min="1" max="500" name="quantity" value="1"
                           form="{{ $formId }}" aria-label="@lang('item.quantity')">
                </div>
                <small class="text-muted flex-grow-1" style="min-width: 12rem">@lang('item.quantity-description')</small>
            </div>
        @endif
    </td>
    <td class="text-nowrap">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" value="true" id="{{ $formId }}-intact" name="is_intact" @if($item->is_intact ?? empty($item)) checked @endif form="{{ $formId }}">
            <label class="form-check-label" for="{{ $formId }}-intact">
                @lang('item.is-intact')
            </label>
        </div>
    </td>
    <td class="text-nowrap d-none d-lg-table-cell">
        <small>{{ $item?->created_at?->format(config('app.time_format')) ?? '-' }}</small>
    </td>
    <td class="text-nowrap" style="width: 1%">
        <div class="d-flex gap-1">
            <button type="submit" form="{{ $formId }}" class="btn btn-primary" title="@lang('general.save')">
                @if(empty($item))
                    <i class="bi bi-plus-lg"></i>
                @else
                    <i class="bi bi-save"></i>
                @endif
            </button>

            @if(!empty($item))
                <a href="{{ route('items.qr', ['item' => $item, 'itemStack' => $itemStack]) }}" class="btn btn-outline-primary" title="@lang('item.download-qr')">
                    <i class="bi bi-qr-code"></i>
                </a>

                <button type="button" class="btn btn-outline-danger" title="@lang('general.delete')"
                        data-bs-toggle="modal" onclick="document.getElementById('deleteForm').action = '{{ route('items.destroy', ['item' => $item, 'itemStack' => $itemStack]) }}'"
                        data-bs-target="#deleteModal"><i class="bi bi-trash"></i></button>
            @endif
        </div>
    </td>
</tr>
