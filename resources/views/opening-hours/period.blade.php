@extends('layouts.page')

@section('addition-scripts')
    @vite(['resources/js/opening-hours-editor.js'])
@endsection

@section('page-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="mb-0">{{ $period->exists ? __('settings.period-edit') : __('settings.period-new') }}</h1>
        <a href="{{ route('admin.opening-hours') }}#periods" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> @lang('settings.opening-hours')</a>
    </div>

    @if($template)
        <div class="alert alert-info mt-3 small">
            <i class="bi bi-copy"></i> @lang('settings.period-copied', ['name' => $template->name])
        </div>
    @endif

    <form method="post" class="bg-white shadow-sm p-3 mt-3"
          action="{{ $period->exists ? route('admin.opening-hours.periods.update', ['period' => $period]) : route('admin.opening-hours.periods.store') }}">
        @csrf
        @if($period->exists)
            @method('PATCH')
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <label for="name" class="form-label">@lang('settings.period-name')</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="255" required
                       value="{{ old('name', $period->name) }}" placeholder="@lang('settings.period-name-placeholder')">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror

                <div class="row g-2 mt-1">
                    <div class="col-6">
                        <label for="starts_on" class="form-label">@lang('settings.period-from')</label>
                        <input type="date" class="form-control @error('starts_on') is-invalid @enderror" id="starts_on" name="starts_on" required
                               value="{{ old('starts_on', $period->starts_on?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-6">
                        <label for="ends_on" class="form-label">@lang('settings.period-until')</label>
                        <input type="date" class="form-control @error('ends_on') is-invalid @enderror" id="ends_on" name="ends_on" required
                               value="{{ old('ends_on', $period->ends_on?->format('Y-m-d')) }}">
                        @error('ends_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="form-text mt-2">@lang('settings.period-form-description')</p>
            </div>

            <div class="col-12 col-lg-8">
                <label class="form-label">@lang('settings.opening-hours')</label>
                <x-opening-hours.week-table :hours="$period->hours ?? []" />
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> @lang('general.save')</button>
        </div>
    </form>
@endsection
