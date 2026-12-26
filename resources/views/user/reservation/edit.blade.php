@extends('layouts.page')

@section('addition-scripts')
    @vite(['resources/js/reservation.js'])
@endsection

@section('page-content')
    <h1>@lang('reservation.title')</h1>
    <p>@lang('reservation.description')</p>

    @if(!empty($openingHours))
        <div class="alert alert-info">
            <i class="bi bi-clock"></i> <b>@lang('reservation.opening-hours')</b>
            <ul class="mb-0">
                @foreach($openingHours as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="reservation-app">
        <form method="post" action="{{ route('reservation.submit') }}">
            @csrf

            <div class="row">

                <div class="col-12 col-md-5">
                    <label for="from" class="form-label"><i class="bi bi-calendar-event"></i> @lang('reservation.from')</label>
                    <input type="datetime-local" v-model="from" @change="updateTimes" class="form-control"
                           :class="{'is-invalid' : fromError}" name="from" id="from">

                    <div v-if="fromError" class="invalid-feedback">
                        @{{ fromErrorMessage }}
                    </div>

                    <div class="mt-2">
                        <label for="to" class="form-label"><i class="bi bi-calendar2-event"></i> @lang('reservation.to')
                        </label>
                        <input type="datetime-local" v-model="to" @change="updateTimes" class="form-control"
                               :class="{'is-invalid' : error}" name="to" id="to">

                        <div v-if="error" class="invalid-feedback">
                            @{{ errorMessage }}
                        </div>

                        <div v-if="notice" class="alert alert-warning mt-2 mb-0 py-2">
                            <i class="bi bi-info-circle"></i> @{{ notice }}
                        </div>
                    </div>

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
                                    <button class="btn border-0" @click.prevent="increaseQuantity(item)" :disabled="item.quantity >= item.total">+</button>
                                </div>
                            </li>
                        </div>
                    </ul>
                </div>

                <div class="mt-2 d-flex justify-content-end gap-2">
                    <a href="{{ route('categories.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> @lang('reservation.add-more-items')
                    </a>
                    <button type="submit" class="btn btn-primary" :class="{disabled: !valid || fromError || organisationLocked}">
                        @lang('reservation.submit')
                    </button>
                </div>

            </div>
        </form>
    </div>
@endsection
