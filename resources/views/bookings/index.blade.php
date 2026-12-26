@extends('layouts.page')

@section('page-content')
    <h1>@lang('booking.list')</h1>
    <p>@lang('booking.list-description')</p>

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
                    @foreach(['open' => 'booking.status-open', 'overdue' => 'booking.status-overdue', 'returned' => 'booking.status-returned', 'all' => 'general.all'] as $value => $label)
                        <option value="{{ $value }}" @if(request('status', 'open') === $value) selected @endif>@lang($label)</option>
                    @endforeach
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
                <a href="{{ route('booking.index') }}" class="btn btn-outline-secondary" title="@lang('general.reset')">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </div>
    </form>

    @if($bookings->isEmpty())
        <div class="mt-4 d-flex w-100 justify-content-center align-items-center">
            <h2>@lang('booking.none-found')</h2>
        </div>
    @else
        <table class="table align-middle">
            <thead class="table-dark text-uppercase">
            <th><x-table.sort-link field="id" label="#" /></th>
            <th><x-table.sort-link field="from" :label="__('reservation.from')" /></th>
            <th><x-table.sort-link field="to" :label="__('reservation.to')" /></th>
            <th><x-table.sort-link field="user" :label="__('reservation.user')" /></th>
            <th><x-table.sort-link field="organisation" :label="__('reservation.organisation')" /></th>
            <th>@lang('general.status')</th>
            <th>@lang('general.action')</th>
            </thead>

            <tbody>
            @foreach($bookings as $booking)
                <tr class="@if($booking->isReturned()) inactive @endif">
                    <td>{{ $booking->id }}</td>
                    <td>{{ $booking->from->format('d.m.y H:i') }}</td>
                    <td>{{ $booking->to->format('d.m.y H:i') }}</td>
                    <td>{{ $booking->user->name }}</td>
                    <td>{{ $booking->organisation->name ?? __('general.none') }}</td>
                    <td>
                        @if($booking->isReturned())
                            <span class="badge bg-secondary rounded-pill">@lang('booking.status-returned')</span>
                            <br><small class="text-muted">{{ $booking->returned_at->format('d.m.y H:i') }}</small>
                        @elseif($booking->isOverdue())
                            <span class="badge bg-danger rounded-pill">@lang('booking.status-overdue')</span>
                        @else
                            <span class="badge bg-success rounded-pill">@lang('booking.status-open')</span>
                        @endif
                    </td>
                    <td>
                        <a class="btn btn-primary @if($booking->isReturned()) disabled @endif" href="{{ route('booking.return', ['booking' => $booking]) }}">
                            @lang('booking.return')
                        </a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $bookings->links() }}
    @endif
@endsection
