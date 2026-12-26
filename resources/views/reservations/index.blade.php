@extends('layouts.page')

@section('page-content')
    <h1>@lang('reservation.list')</h1>
    <p>@lang('reservation.list-description')</p>

    <x-delete-section></x-delete-section>

    <form id="search" method="get" class="bg-white shadow-sm p-3 mb-3">
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="direction" value="{{ request('direction') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="filter-user" class="form-label">@lang('reservation.user')</label>
                <input type="text" class="form-control" id="filter-user" name="user" value="{{ request('user') }}"
                       placeholder="@lang('reservation.user-placeholder')">
            </div>
            <div class="col-12 col-md-3">
                <label for="filter-organisation" class="form-label">@lang('reservation.organisation')</label>
                <select class="form-select" id="filter-organisation" name="organisation">
                    <option value="">-- @lang('general.all') --</option>
                    <option value="none" @if(request('organisation') === 'none') selected @endif>@lang('general.none')</option>
                    @foreach($organisations as $id => $organisation)
                        <option value="{{ $id }}" @if(request('organisation') == $id) selected @endif>{{ $organisation }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-status" class="form-label">@lang('general.status')</label>
                <select class="form-select" id="filter-status" name="status">
                    <option value="">-- @lang('general.all') --</option>
                    <option value="open" @if(request('status') === 'open') selected @endif>@lang('reservation.status-open')</option>
                    <option value="fulfilled" @if(request('status') === 'fulfilled') selected @endif>@lang('reservation.status-fulfilled')</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-date" class="form-label">@lang('general.date')</label>
                <input type="date" class="form-control" id="filter-date" name="date" value="{{ request('date') }}"
                       title="@lang('reservation.date-filter-description')">
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel"></i> @lang('general.filter')
                </button>
                <a href="{{ route('reservations.index') }}" class="btn btn-outline-secondary" title="@lang('general.reset')">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </div>
    </form>

    @if($reservations->isEmpty())
        <div class="mt-4 text-center">
            <h3 class="text-muted">@lang('reservation.none')</h3>
        </div>
    @else
        <table class="table align-middle">
            <thead class="table-dark text-uppercase">
                <th><x-table.sort-link field="id" label="#" /></th>
                <th>
                    <x-table.sort-link field="from" :label="__('reservation.from')" />
                    <br>
                    <x-table.sort-link field="to" :label="__('reservation.to')" />
                </th>
                <th><x-table.sort-link field="user" :label="__('reservation.user')" /></th>
                <th class="d-none d-md-table-cell"><x-table.sort-link field="organisation" :label="__('reservation.organisation')" /></th>
                <th>@lang('reservation.item-list')</th>
                <th class="d-none d-lg-table-cell"><x-table.sort-link field="submitted_at" :label="__('reservation.submitted-at')" /></th>
                <th>@lang('general.action')</th>
            </thead>

            <tbody>
                @foreach($reservations as $reservation)
                    <tr class="@if($reservation->isFulfilled()) inactive @endif">
                        <td>{{ $reservation->id }}</td>
                        <td class="text-center">
                            <span class="badge bg-primary rounded-pill">
                                {{ (int) $reservation->from->diffInDays($reservation->to) }} @lang('general.days')
                            </span><br>
                            {{ $reservation->from->format('d.m.y H:i') }}<br>{{ $reservation->to->format('d.m.y H:i') }}
                        </td>
                        <td>
                            {{ $reservation->user->name }}
                            <div class="d-block d-md-none">
                                <small>{{ $reservation->organisation?->name }}</small>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            {{ $reservation->organisation->name ?? __('general.none') }}
                            @if($reservation->organisation?->is_locked)
                                <span class="badge bg-danger rounded-pill"><i class="bi bi-lock-fill"></i> @lang('organisation.locked')</span>
                            @endif
                        </td>
                        <td>
                            {{ $reservation->itemStackNamesString() }}
                        </td>
                        <td class="d-none d-lg-table-cell">
                            {{ $reservation->submitted_at?->format('d.m.y H:i') }}
                            @if($reservation->isFulfilled())
                                <br><small class="text-muted">@lang('reservation.fulfilled', ['date' => $reservation->fulfilled_at->format('d.m.y H:i')])</small>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-primary @if($reservation->isFulfilled()) disabled @endif"
                               href="{{ route('reservations.collect', ['reservation' => $reservation]) }}">
                                <i class="bi bi-qr-code-scan"></i> @lang('reservation.collect')
                            </a>

                            <form class="mt-1" method="post" action="{{ route('reservations.cancel', ['reservation' => $reservation]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-danger @if($reservation->isFulfilled()) disabled @endif">
                                    <i class="bi bi-x-circle"></i> @lang('reservation.cancel')
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $reservations->links() }}
    @endif

@endsection
