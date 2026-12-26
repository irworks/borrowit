@extends('layouts.page')

@section('addition-scripts')
    <script>
        window.RESERVATION_CONFIG = @json($reservationConfig);
    </script>
    @vite(['resources/js/reservation.js'])
@endsection

@section('page-content')
    <h1>@lang('reservation.title')</h1>
    <p>@lang('reservation.description')</p>

    @if(!empty($openingHours['current']['lines']) || !empty($openingHours['closed']) || !empty($openingHours['upcoming']))
        <div class="alert alert-info">
            <div class="row g-3">
                @if(!empty($openingHours['current']['lines']))
                    <div class="col-12 col-md-4">
                        <i class="bi bi-clock"></i> <b>@lang('reservation.opening-hours')</b>
                        @if($openingHours['current']['name'])
                            <div class="small">{{ $openingHours['current']['name'] }}, @lang('reservation.valid-until', ['date' => $openingHours['current']['until']])</div>
                        @endif
                        <ul class="mb-0">
                            @foreach($openingHours['current']['lines'] as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @foreach($openingHours['upcoming'] as $period)
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-range"></i> <b>{{ $period['name'] }}</b>
                        <div class="small">{{ $period['from'] }} - {{ $period['until'] }}</div>
                        <ul class="mb-0">
                            @forelse($period['lines'] as $line)
                                <li>{{ $line }}</li>
                            @empty
                                <li>@lang('settings.closed')</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach

                @if(!empty($openingHours['closed']))
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-x"></i> <b>@lang('reservation.closed-days')</b>
                        <ul class="mb-0">
                            @foreach($openingHours['closed'] as $closedDay)
                                <li>{{ $closedDay }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div id="reservation-app">
        <form method="post" action="{{ route('reservation.submit') }}">
            @csrf

            <div class="row">

                <div class="col-12 col-md-5">
                    <fieldset>
                        <legend class="form-label fs-6 mb-1"><i class="bi bi-calendar-event"></i> @lang('reservation.from')</legend>
                        <div class="row g-2">
                            <div class="col-7">
                                <label for="from-date" class="visually-hidden">@lang('reservation.from') (@lang('general.date'))</label>
                                <input type="date" id="from-date" class="form-control" :min="today" v-model="fromDate" @change="onFromDateChange"
                                       :class="{'is-invalid': fromClosed || fromInPast}">
                            </div>
                            <div class="col-5">
                                <label for="from-time" class="visually-hidden">@lang('reservation.from') (@lang('general.time'))</label>
                                <select v-if="configured" id="from-time" class="form-select" v-model="fromTime" @change="onFromTimeChange" :disabled="fromSlots.length === 0">
                                    <option value="" disabled>--:--</option>
                                    <option v-for="slot in fromSlots" :key="slot" :value="slot">@{{ slot }}</option>
                                </select>
                                <input v-else type="time" step="900" id="from-time" class="form-control" v-model="fromTime" @change="onFromTimeChange">
                            </div>
                        </div>
                        <div class="form-text" v-if="fromDate && !fromClosed">
                            @{{ formatDisplayDate(fromDate) }}<span v-if="configured">, @lang('reservation.opened') @{{ hoursLabel(fromDate) }}</span>
                        </div>
                        <div v-if="fromInPast" class="text-danger small mt-1">
                            <i class="bi bi-exclamation-circle"></i> @lang('reservation.from-in-past')
                        </div>
                        <div v-else-if="fromClosed" class="text-danger small mt-1">
                            <i class="bi bi-exclamation-circle"></i> @lang('reservation.from-closed')
                            <span v-if="closedReason(fromDate)">(@{{ closedReason(fromDate) }})</span>
                            <button v-if="nextOpenFromDate" type="button" class="btn btn-link btn-sm p-0 align-baseline" @click="jumpToNextOpenFromDate">
                                @lang('reservation.jump-to-next-open-day') @{{ formatDisplayDate(nextOpenFromDate) }}
                            </button>
                        </div>
                    </fieldset>

                    <fieldset class="mt-3">
                        <legend class="form-label fs-6 mb-1"><i class="bi bi-calendar2-event"></i> @lang('reservation.to')</legend>
                        <div class="row g-2">
                            <div class="col-7">
                                <label for="to-date" class="visually-hidden">@lang('reservation.to') (@lang('general.date'))</label>
                                <input type="date" id="to-date" class="form-control" :min="fromDate || today" v-model="toDate" @change="onToDateChange"
                                       :class="{'is-invalid': error}">
                            </div>
                            <div class="col-5">
                                <label for="to-time" class="visually-hidden">@lang('reservation.to') (@lang('general.time'))</label>
                                <select v-if="configured" id="to-time" class="form-select" v-model="toTime" @change="onToTimeChange" :disabled="toSlots.length === 0"
                                        :class="{'is-invalid': error}">
                                    <option value="" disabled>--:--</option>
                                    <option v-for="slot in toSlots" :key="slot" :value="slot" :disabled="toDate === fromDate && slot < fromTime">@{{ slot }}</option>
                                </select>
                                <input v-else type="time" step="900" id="to-time" class="form-control" v-model="toTime" @change="onToTimeChange"
                                       :class="{'is-invalid': error}">
                            </div>
                        </div>
                        <div class="form-text" v-if="toDate">
                            @{{ formatDisplayDate(toDate) }}<span v-if="configured && hoursLabel(toDate)">, @lang('reservation.opened') @{{ hoursLabel(toDate) }}</span>
                        </div>
                        <div v-if="error" class="text-danger small mt-1">
                            <i class="bi bi-exclamation-circle"></i> @{{ errorMessage }}
                        </div>
                        <div v-if="notice" class="alert alert-warning mt-2 mb-0 py-2">
                            <i class="bi bi-info-circle"></i> @{{ notice }}
                        </div>
                    </fieldset>

                    <div class="mt-2">
                        <label for="organisation_id" class="form-label"><i class="bi bi-people"></i> @lang('reservation.organisation')</label>
                        <select class="form-select" id="organisation_id" name="organisation_id" v-model="organisationId" @change="updateOrganisation"
                                :class="{'is-invalid': organisationLocked}">
                            @foreach($organisations as $id => $organisation)
                                <option value="{{ $id }}">{{ $organisation }}</option>
                            @endforeach
                        </select>
                        <div v-if="organisationLocked" class="invalid-feedback">@lang('reservation.organisation-locked')</div>
                        <div class="form-text">@lang('reservation.organisation-description')</div>
                    </div>
                </div>

                <div class="col-0 col-md-1"></div>

                <div class="col-12 col-md-6 mt-3 mt-md-0">
                    <span><i class="bi bi-card-list"></i> @lang('reservation.items')</span>

                    <ul class="mt-2 placeholder-glow list-group">
                        <div v-if="loading">
                            @foreach($items as $item)
                                <li class="list-group-item">
                                    <span class="placeholder col-12"></span>
                                </li>
                            @endforeach
                        </div>

                        <div v-else>
                            <li v-for="item in items"
                                class="list-group-item d-flex justify-content-between align-items-center"
                                :class="{ 'bg-danger text-light': !item.available }">
                                <div>
                                    @{{ item.item.name }}
                                    <div v-if="!item.available && (item.total - item.reserved - item.booked) > 0">
                                        <small><b>@{{ item.total - item.reserved - item.booked }}</b> @lang('reservation.would-be-available')</small>
                                    </div>
                                </div>

                                <div>
                                    <button class="btn" @click.prevent="decreaseQuantity(item)">-</button>
                                    <span class="badge bg-primary rounded-pill">@{{ item.quantity }} @lang('general.pieces')</span>
                                    <button v-if="!item.item.is_set" class="btn border-0" @click.prevent="increaseQuantity(item)" :disabled="item.quantity >= item.total">+</button>
                                    <div v-else class="text-end"><small class="text-muted"><i class="bi bi-collection"></i> @lang('item-stack.set-only')</small></div>
                                </div>
                            </li>
                        </div>
                    </ul>
                </div>

                <div class="mt-2 d-flex justify-content-end gap-2">
                    <a href="{{ route('categories.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> @lang('reservation.add-more-items')
                    </a>
                    <button type="submit" class="btn btn-primary" :class="{disabled: !valid || !complete || saving || error || organisationLocked}">
                        @lang('reservation.submit')
                    </button>
                </div>

            </div>
        </form>
    </div>
@endsection
