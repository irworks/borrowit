@extends('layouts.page')

@section('page-content')
    <h1>@lang('organisation.overview')</h1>
    <p>@lang('organisation.overview-description')</p>

    <x-delete-section>
        @lang('organisation.delete-description')
    </x-delete-section>

    <form id="search" method="get"></form>

    <table class="table align-middle">
        <thead class="table-dark text-uppercase">
            <th class="align-text-top">#</th>
            <th>
                <label for="search-name">@lang('organisation.name')</label>
                <input class="form-control primary-lighter" type="text" id="search-name" name="name" form="search"
                       value="{{ request('name') }}" placeholder="@lang('organisation.name-placeholder')">
            </th>
            <th class="text-center align-text-top">@lang('organisation.members')</th>
            <th class="text-center align-text-top">@lang('organisation.rentals')</th>
            <th class="align-text-top">@lang('general.created-at')</th>
            <th>
                @lang('general.action')
                <div>
                    <button type="submit" class="btn btn-light" form="search">
                        <i class="bi bi-funnel"></i> @lang('general.filter')
                    </button>
                </div>
            </th>
        </thead>

        <tbody>
            @can('create', \App\Models\Organisation::class)
                <x-organisation.form></x-organisation.form>
            @endcan

            @foreach($organisations as $organisation)
                <x-organisation.form :organisation="$organisation"></x-organisation.form>
            @endforeach
        </tbody>
    </table>

@endsection
