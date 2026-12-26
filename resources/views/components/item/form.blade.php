@props(['item' => null, 'itemStack' => null])
<tr>
    <td>
        {{ $item->id ?? '' }}

        <form method="post" id="item-{{ $item->id ?? 0 }}"
              action="{{ empty($item) ? route('items.store', ['itemStack' => $itemStack]) : route('items.update', ['itemStack' => $itemStack, 'item' => $item]) }}"
        >
            @csrf
            @if(!empty($item))
                @method('PATCH')
            @endif
        </form>
    </td>
    <td>
        <input type="hidden" name="item_stack_id" form="item-{{ $item->id ?? 0 }}"
               value="{{ $itemStack->id ?? '' }}">

        <label class="visually-hidden" for="name">@lang('item.name')</label>
        <div class="d-flex gap-2">
            <input class="form-control" type="text" id="name" name="name" form="item-{{ $item->id ?? 0 }}"
                    value="{{ $item->name ?? '' }}" placeholder="@lang('item.name')" @if(!empty($item)) required @endif>

            @if(empty($item))
                <div class="input-group" style="max-width: 11rem" title="@lang('item.quantity-description')">
                    <span class="input-group-text">×</span>
                    <input class="form-control" type="number" min="1" max="500" name="quantity" value="1"
                           form="item-0" aria-label="@lang('item.quantity')">
                    <span class="input-group-text">@lang('general.pieces')</span>
                </div>
            @endif
        </div>
        @if(empty($item))
            <div class="form-text">@lang('item.quantity-description')</div>
        @endif
    </td>
    <td>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" value="true" id="is_intact-{{ $item->id ?? 0 }}" name="is_intact" @if($item->is_intact ?? empty($item)) checked @endif form="item-{{ $item->id ?? 0 }}">
            <label class="form-check-label" for="is_intact-{{ $item->id ?? 0 }}">
                @lang('item.is-intact')
            </label>
        </div>
    </td>
    <td>
        {{ $item->created_at ?? '-' }}
    </td>
    <td>
        <button type="submit" form="item-{{ $item->id ?? 0 }}" class="btn btn-primary">
            @if(empty($item))
                <i class="bi bi-save-fill"></i>
            @else
                <i class="bi bi-save"></i>
            @endif
        </button>

        @if(!empty($item))
            <a href="{{ route('items.edit', ['item' => $item, 'itemStack' => $itemStack]) }}" type="button" class="btn btn-primary ms-2">
                <i class="bi bi-pencil-square"></i>
            </a>

            <a href="{{ route('items.qr', ['item' => $item, 'itemStack' => $itemStack]) }}" type="button" class="btn btn-primary ms-2">
                <i class="bi bi-qr-code"></i>
            </a>

            <button type="button" class="btn btn-danger ms-2"
                    data-bs-toggle="modal" onclick="document.getElementById('deleteForm').action = '{{ route('items.destroy', ['item' => $item, 'itemStack' => $itemStack]) }}'"
                    data-bs-target="#deleteModal"><i class="bi bi-trash"></i></button>
        @endif
    </td>
</tr>
