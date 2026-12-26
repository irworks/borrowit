@props(['organisation' => null])
<tr @if($organisation?->is_locked) class="table-active" @endif>
    <td>
        {{ $organisation->id ?? '' }}

        <form method="post" id="org-{{ $organisation->id ?? 0 }}"
              action="{{ empty($organisation) ? route('organisations.store') : route('organisations.update', ['organisation' => $organisation]) }}"
        >
            @csrf
            @if(!empty($organisation))
                @method('PATCH')
            @endif
        </form>
    </td>
    <td>
        <label class="visually-hidden" for="org-name-{{ $organisation->id ?? 0 }}">@lang('organisation.name')</label>
        <input class="form-control" type="text" id="org-name-{{ $organisation->id ?? 0 }}" name="name" form="org-{{ $organisation->id ?? 0 }}"
                value="{{ $organisation->name ?? '' }}" placeholder="@if(empty($organisation))@lang('organisation.new')@else@lang('organisation.name')@endif" required>
        @if($organisation?->is_locked)
            <span class="badge bg-danger rounded-pill mt-1"><i class="bi bi-lock-fill"></i> @lang('organisation.locked')</span>
        @endif
    </td>
    <td class="text-center">
        @if(!empty($organisation))
            <a href="{{ route('users.index', ['organisation' => $organisation->id]) }}">{{ $organisation->users_count }}</a>
        @else
            -
        @endif
    </td>
    <td class="text-center">
        @if(!empty($organisation))
            {{ $organisation->reservations_count }} / {{ $organisation->bookings_count }}
        @else
            -
        @endif
    </td>
    <td>
        {{ $organisation?->created_at_string ?? '-' }}
    </td>
    <td>
        <div class="d-flex gap-1">
            <button type="submit" form="org-{{ $organisation->id ?? 0 }}" class="btn btn-primary" title="@lang('general.save')">
                @if(empty($organisation))
                    <i class="bi bi-save-fill"></i>
                @else
                    <i class="bi bi-save"></i>
                @endif
            </button>

            @if(!empty($organisation))
                <form method="post" action="{{ route('organisations.lock', ['organisation' => $organisation]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn @if($organisation->is_locked) btn-outline-success @else btn-outline-danger @endif"
                            title="@lang($organisation->is_locked ? 'organisation.unlock' : 'organisation.lock')">
                        @if($organisation->is_locked)
                            <i class="bi bi-unlock"></i>
                        @else
                            <i class="bi bi-lock"></i>
                        @endif
                    </button>
                </form>

                <button type="button" class="btn btn-danger ms-2" title="@lang('general.delete')"
                        data-bs-toggle="modal" onclick="document.getElementById('deleteForm').action = '{{ route('organisations.destroy', ['organisation' => $organisation]) }}'"
                        data-bs-target="#deleteModal"><i class="bi bi-trash"></i></button>
            @endif
        </div>
    </td>
</tr>
