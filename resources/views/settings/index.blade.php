@extends('layouts.page')

@section('page-content')
    <h1>@lang('settings.admin')</h1>
    <p>@lang('settings.admin-description')</p>

    <x-delete-section />

    <div class="row">
        <div class="col-12 col-md-6">
            <div class="bg-white shadow shadow-sm">
                <div class="ps-4 pt-4">
                    <h4>@lang('settings.domain-list')</h4>
                    <p>@lang('settings.domain-list-description')</p>
                </div>
                <table class="table align-middle">
                    <thead class="table-dark text-uppercase">
                        <th>#</th>
                        <th>@lang('domain.name')</th>
                        <th>@lang('general.active')</th>
                        <th>@lang('general.action')</th>
                    </thead>
                    <tbody>
                    <x-domain.form />

                    @foreach($domains as $domain)
                        <x-domain.form :domain="$domain" />
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="bg-white shadow shadow-sm p-4 mb-4">
                <h4>@lang('settings.opening-hours')</h4>
                <p>@lang('settings.opening-hours-description')</p>

                <form method="post" action="{{ route('admin.settings.opening-hours') }}">
                    @csrf
                    <table class="table align-middle">
                        <thead>
                            <th>@lang('settings.weekday')</th>
                            <th>@lang('settings.opens')</th>
                            <th>@lang('settings.closes')</th>
                        </thead>
                        <tbody>
                        @foreach($openingHours as $day => $hours)
                            <tr>
                                <td>@lang('settings.weekday-' . $day)</td>
                                <td>
                                    <input type="time" class="form-control @error('hours.' . $day . '.open') is-invalid @enderror"
                                           name="hours[{{ $day }}][open]" aria-label="@lang('settings.weekday-' . $day) @lang('settings.opens')"
                                           value="{{ old('hours.' . $day . '.open', $hours['open']) }}">
                                </td>
                                <td>
                                    <input type="time" class="form-control @error('hours.' . $day . '.close') is-invalid @enderror"
                                           name="hours[{{ $day }}][close]" aria-label="@lang('settings.weekday-' . $day) @lang('settings.closes')"
                                           value="{{ old('hours.' . $day . '.close', $hours['close']) }}">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> @lang('general.save')</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow shadow-sm p-4 mb-4">
                <h4>@lang('settings.notifications')</h4>
                <p>@lang('settings.notifications-description')</p>

                <form method="post" action="{{ route('admin.settings.notifications') }}">
                    @csrf
                    <label for="notification_email" class="form-label">@lang('settings.notification-email')</label>
                    <input type="text" class="form-control @error('notification_email') is-invalid @enderror" id="notification_email"
                           name="notification_email" value="{{ old('notification_email', $notificationEmail) }}" placeholder="asta@example.com">
                    <div class="form-text">@lang('settings.notification-email-description')</div>
                    <div class="d-flex justify-content-end mt-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> @lang('general.save')</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow shadow-sm p-4 mb-4">
                <h4>@lang('settings.qr')</h4>
                <p>@lang('settings.qr-description')</p>

                <div class="row">
                    <div class="col-12 col-lg-5 text-center mb-3">
                        <img src="{{ route('admin.settings.qr.preview') }}?v={{ now()->timestamp }}" alt="@lang('settings.qr-preview')"
                             class="img-fluid border" style="max-height: 220px">
                        <div class="form-text">@lang('settings.qr-preview')</div>
                    </div>
                    <div class="col-12 col-lg-7">
                        <form method="post" action="{{ route('admin.settings.qr') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-2">
                                <label for="qr-logo" class="form-label">@lang('settings.qr-logo')</label>
                                <input type="file" class="form-control @error('logo') is-invalid @enderror" id="qr-logo" name="logo"
                                       accept="image/png,image/jpeg,image/gif,image/webp">
                                <div class="form-text">@lang('settings.qr-logo-description')</div>
                            </div>

                            @if($qr['hasCustomLogo'])
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="qr-reset-logo" name="reset_logo">
                                    <label class="form-check-label" for="qr-reset-logo">@lang('settings.qr-reset-logo')</label>
                                </div>
                            @endif

                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="qr-show-logo" name="show_logo" @if($qr['showLogo']) checked @endif>
                                <label class="form-check-label" for="qr-show-logo">@lang('settings.qr-show-logo')</label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="qr-show-subtitle" name="show_subtitle" @if($qr['showSubtitle']) checked @endif>
                                <label class="form-check-label" for="qr-show-subtitle">@lang('settings.qr-show-subtitle')</label>
                            </div>

                            <div class="d-flex justify-content-end mt-2">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> @lang('general.save')</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow shadow-sm p-4">
                <h4>@lang('settings.app-information')</h4>
                <p>@lang('settings.app-information-description')</p>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Name<br><small>APP_NAME</small></span>
                    <span>{{ config('app.name') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Main URL<br><small>APP_URL</small></span>
                    <span>{{ config('app.url') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>QR Code Base URL<br><small>QR_BASE_URL</small></span>
                    <span>{{ config('qr.url') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Timezone<br><small>APP_TIMEZONE</small></span>
                    <span>{{ config('app.timezone') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Default Locale<br><small>APP_DEFAULT_LOCALE</small></span>
                    <span>{{ config('app.locale') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Mail Host<br><small>MAIL_HOST, MAIL_PORT</small></span>
                    <span>{{ config('mail.mailers.smtp.host') }}:{{ config('mail.mailers.smtp.port') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Mail From<br><small>MAIL_FROM_NAME, MAIL_FROM_ADDRESS</small></span>
                    <span>{{ config('mail.from.name') }} ({{ config('mail.from.address') }})</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span>Version</span>
                    <span>{{ config('app.version.branch') }}-{{ config('app.version.commit') }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection
