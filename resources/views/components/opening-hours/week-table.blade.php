@props(['hours' => []])
@php($hours = \App\Services\OpeningHoursService::normalizeWeek($hours))
<div class="table-responsive" data-opening-hours-editor>
    <table class="table table-sm align-middle">
        <thead>
            <th>@lang('settings.weekday')</th>
            <th>@lang('settings.opens')</th>
            <th>@lang('settings.closes')</th>
            <th class="text-end"><span class="visually-hidden">@lang('general.action')</span></th>
        </thead>
        <tbody>
        @foreach($hours as $day => $dayHours)
            <tr data-day="{{ $day }}">
                <td class="text-nowrap">@lang('settings.weekday-' . $day)</td>
                <td>
                    <input type="time" class="form-control form-control-sm @error('hours.' . $day . '.open') is-invalid @enderror" data-field="open"
                           name="hours[{{ $day }}][open]" aria-label="@lang('settings.weekday-' . $day) @lang('settings.opens')"
                           value="{{ old('hours.' . $day . '.open', $dayHours['open']) }}">
                </td>
                <td>
                    <input type="time" class="form-control form-control-sm @error('hours.' . $day . '.close') is-invalid @enderror" data-field="close"
                           name="hours[{{ $day }}][close]" aria-label="@lang('settings.weekday-' . $day) @lang('settings.closes')"
                           value="{{ old('hours.' . $day . '.close', $dayHours['close']) }}">
                </td>
                <td class="text-end text-nowrap">
                    <div class="btn-group btn-group-sm">
                        @if($day < 7)
                            <button type="button" class="btn btn-outline-primary" data-copy="next"
                                    title="@lang('settings.copy-to-next-day')" aria-label="@lang('settings.copy-to-next-day')">
                                <i class="bi bi-arrow-down"></i>
                            </button>
                        @endif
                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
                                title="@lang('settings.copy-to')">
                            <i class="bi bi-copy"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">@lang('settings.copy-to')</h6></li>
                            <li><button type="button" class="dropdown-item" data-copy="weekdays">@lang('settings.copy-to-weekdays')</button></li>
                            <li><button type="button" class="dropdown-item" data-copy="all">@lang('settings.copy-to-all')</button></li>
                            <li><hr class="dropdown-divider"></li>
                            @foreach(range(1, 7) as $target)
                                @if($target !== $day)
                                    <li><button type="button" class="dropdown-item" data-copy="{{ $target }}">@lang('settings.weekday-' . $target)</button></li>
                                @endif
                            @endforeach
                        </ul>
                        <button type="button" class="btn btn-outline-danger" data-copy="clear"
                                title="@lang('settings.clear-day')" aria-label="@lang('settings.clear-day')">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<small class="text-muted d-block mb-2">@lang('settings.copy-hint')</small>
