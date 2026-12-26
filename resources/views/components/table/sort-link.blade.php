@props(['field', 'label', 'default' => false])
@php
    $currentSort = request('sort', $default ? $field : null);
    $currentDirection = request('direction', 'asc') === 'desc' ? 'desc' : 'asc';
    $isActive = $currentSort === $field;
    $nextDirection = $isActive && $currentDirection === 'asc' ? 'desc' : 'asc';
@endphp
<a href="{{ request()->fullUrlWithQuery(['sort' => $field, 'direction' => $nextDirection, 'page' => null]) }}"
   class="text-reset text-decoration-none text-nowrap" title="@lang('general.sort')">
    {{ $label }}
    @if($isActive)
        <i class="bi {{ $currentDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down' }}"></i>
    @else
        <i class="bi bi-arrow-down-up opacity-50"></i>
    @endif
</a>
