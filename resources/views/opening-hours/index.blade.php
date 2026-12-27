@extends('layouts.page')

@section('addition-scripts')
    @vite(['resources/js/opening-hours-editor.js'])
@endsection

@section('page-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="mb-0">@lang('settings.opening-hours')</h1>
        <a href="{{ route('admin.settings') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> @lang('settings.admin')</a>
    </div>
    <p class="mt-2">@lang('settings.opening-hours-page-description')</p>

    <div class="alert alert-light border small">
        <b><i class="bi bi-info-circle"></i> @lang('settings.opening-hours-rules-title')</b>
        <ol class="mb-0 mt-1">
            <li>@lang('settings.opening-hours-rule-closed')</li>
            <li>@lang('settings.opening-hours-rule-period')</li>
            <li>@lang('settings.opening-hours-rule-standard')</li>
        </ol>
    </div>

    <div class="row g-4">
        {{-- Periods --}}
        <div class="col-12 col-xl-7" id="periods">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-light border-0 d-flex justify-content-between align-items-center">
                    <h2 class="h5 m-0"><i class="bi bi-calendar-range me-1"></i> @lang('settings.periods')</h2>
                    <a href="{{ route('admin.opening-hours.periods.create') }}" class="btn btn-light btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('settings.period-new')
                    </a>
                </div>
                <div class="card-body p-0">
                    <p class="text-muted small px-3 pt-3">@lang('settings.periods-description')</p>

                    @if($periods->isEmpty())
                        <p class="text-center text-muted pb-3">@lang('settings.periods-none')</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <th>@lang('settings.period-name')</th>
                                    <th>@lang('settings.period-range')</th>
                                    <th>@lang('settings.opening-hours')</th>
                                    <th style="width: 1%"><span class="visually-hidden">@lang('general.action')</span></th>
                                </thead>
                                <tbody>
                                @foreach($periods as $period)
                                    <tr class="@if($period->isPast()) text-muted @endif">
                                        <td>
                                            {{ $period->name }}
                                            @if($period->isActive())
                                                <span class="badge bg-success rounded-pill">@lang('settings.period-active')</span>
                                            @elseif($period->isPast())
                                                <span class="badge bg-secondary rounded-pill">@lang('settings.period-past')</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $period->starts_on->format('d.m.Y') }}<br>{{ $period->ends_on->format('d.m.Y') }}</td>
                                        <td class="small">
                                            @forelse(\App\Services\OpeningHoursService::formatWeek($period->hours) as $line)
                                                {{ $line }}<br>
                                            @empty
                                                @lang('settings.closed')
                                            @endforelse
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="d-flex gap-1">
                                                <a href="{{ route('admin.opening-hours.periods.edit', ['period' => $period]) }}" class="btn btn-sm btn-primary" title="@lang('general.edit')">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="{{ route('admin.opening-hours.periods.create', ['copy' => $period->id]) }}" class="btn btn-sm btn-outline-primary" title="@lang('settings.period-duplicate')">
                                                    <i class="bi bi-copy"></i>
                                                </a>
                                                <form method="post" action="{{ route('admin.opening-hours.periods.destroy', ['period' => $period]) }}"
                                                      onsubmit="return confirm(@js(__('settings.period-delete-confirm', ['name' => $period->name])))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="@lang('general.delete')"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Closed days --}}
        <div class="col-12 col-xl-5" id="closed-days">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-light border-0">
                    <h2 class="h5 m-0"><i class="bi bi-calendar-x me-1"></i> @lang('settings.closed-days')</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.closed-days-description')</p>

                    <form method="post" action="{{ route('admin.opening-hours.closed-days.store') }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-6">
                            <label for="closed-from" class="form-label small mb-1">@lang('settings.closed-from')</label>
                            <input type="date" class="form-control form-control-sm @error('starts_on') is-invalid @enderror" id="closed-from" name="starts_on"
                                   min="{{ date('Y-m-d') }}" onchange="document.getElementById('closed-until').min = this.value"
                                   value="{{ old('starts_on') }}" required>
                        </div>
                        <div class="col-6">
                            <label for="closed-until" class="form-label small mb-1">@lang('settings.closed-until') <span class="text-muted">(@lang('general.optional'))</span></label>
                            <input type="date" class="form-control form-control-sm @error('ends_on') is-invalid @enderror" id="closed-until" name="ends_on"
                                   value="{{ old('ends_on') }}">
                        </div>
                        <div class="col-12 col-sm-8">
                            <label for="closed-reason" class="form-label small mb-1">@lang('settings.closed-reason')</label>
                            <input type="text" class="form-control form-control-sm" id="closed-reason" name="reason" maxlength="255"
                                   value="{{ old('reason') }}" placeholder="@lang('settings.closed-reason-placeholder')">
                        </div>
                        <div class="col-12 col-sm-4">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg"></i> @lang('general.add')</button>
                        </div>
                    </form>

                    @if($closedDays->isEmpty())
                        <p class="text-center text-muted mb-0">@lang('settings.closed-days-none')</p>
                    @else
                        <ul class="list-group">
                            @foreach($closedDays as $closedDay)
                                <li class="list-group-item d-flex justify-content-between align-items-center @if($closedDay->isPast()) text-muted @endif">
                                    <span><i class="bi bi-calendar-x text-danger"></i> {{ $closedDay->label() }}</span>
                                    <form method="post" action="{{ route('admin.opening-hours.closed-days.destroy', ['closedDay' => $closedDay]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="@lang('general.delete')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        {{-- Standard hours --}}
        <div class="col-12 col-xl-5" id="standard">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-light border-0">
                    <h2 class="h5 m-0"><i class="bi bi-clock me-1"></i> @lang('settings.standard-hours')</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.standard-hours-description')</p>
                    <form method="post" action="{{ route('admin.settings.opening-hours') }}">
                        @csrf
                        <x-opening-hours.week-table :hours="$standardHours" />
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> @lang('general.save')</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Preview --}}
        <div class="col-12 col-xl-7" id="preview">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-light border-0">
                    <h2 class="h5 m-0"><i class="bi bi-eye me-1"></i> @lang('settings.preview')</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        @lang('settings.preview-description')
                        @if(!$configured)
                            <br><b>@lang('settings.not-configured')</b>
                        @endif
                    </p>
                    <div class="row row-cols-2 row-cols-sm-4 row-cols-lg-7 g-1 small">
                        @foreach($preview as $date => $day)
                            @php($carbon = \Carbon\Carbon::parse($date))
                            <div class="col">
                                <div class="border rounded p-1 h-100 @if($day['closed'] || !$day['open']) bg-light text-muted @endif"
                                     title="{{ $day['period'] ?? __('settings.standard-hours') }}">
                                    <div class="fw-bold">@lang('settings.weekday-short-' . $carbon->isoWeekday()) {{ $carbon->format('d.m.') }}</div>
                                    @if($day['closed'])
                                        <span class="text-danger">{{ $day['closed'] }}</span>
                                    @elseif($day['open'])
                                        {{ $day['open'] }}–{{ $day['close'] }}
                                    @else
                                        @lang('settings.closed')
                                    @endif
                                    @if($day['period'])
                                        <div class="text-truncate text-muted" style="font-size: .7rem">{{ $day['period'] }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 text-end">
        @if($showPast)
            <a href="{{ route('admin.opening-hours') }}" class="small">@lang('settings.hide-past')</a>
        @else
            <a href="{{ route('admin.opening-hours', ['past' => 1]) }}" class="small">@lang('settings.show-past')</a>
        @endif
    </div>
@endsection
