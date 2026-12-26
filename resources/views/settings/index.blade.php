@extends('layouts.page')

@section('page-content')
    <h1>@lang('settings.admin')</h1>
    <p>@lang('settings.admin-description')</p>

    <x-delete-section />

    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="@lang('settings.admin')">
        <a class="btn btn-sm btn-outline-primary" href="#opening-hours"><i class="bi bi-clock"></i> @lang('settings.opening-hours')</a>
        <a class="btn btn-sm btn-outline-primary" href="#qr"><i class="bi bi-qr-code"></i> @lang('settings.qr')</a>
        <a class="btn btn-sm btn-outline-primary" href="#notifications"><i class="bi bi-envelope"></i> @lang('settings.notifications')</a>
        <a class="btn btn-sm btn-outline-primary" href="#domain-list"><i class="bi bi-at"></i> @lang('settings.domain-list')</a>
        <a class="btn btn-sm btn-outline-primary" href="#app-information"><i class="bi bi-info-circle"></i> @lang('settings.app-information')</a>
    </nav>

    <div class="row g-4">
        <div class="col-12 col-xl-6" id="opening-hours">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-primary text-light border-0">
                    <h4 class="h5 m-0"><i class="bi bi-clock me-1"></i> @lang('settings.opening-hours')</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.opening-hours-description')</p>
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
            </div>
        </div>

        <div class="col-12 col-xl-6" id="qr">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-primary text-light border-0">
                    <h4 class="h5 m-0"><i class="bi bi-qr-code me-1"></i> @lang('settings.qr')</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.qr-description')</p>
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
            </div>
        </div>

        <div class="col-12 col-xl-6" id="notifications">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-primary text-light border-0">
                    <h4 class="h5 m-0"><i class="bi bi-envelope me-1"></i> @lang('settings.notifications')</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.notifications-description')</p>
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
            </div>
        </div>

        <div class="col-12 col-xl-6" id="domain-list">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-primary text-light border-0">
                    <h4 class="h5 m-0"><i class="bi bi-at me-1"></i> @lang('settings.domain-list')</h4>
                </div>
                <div class="card-body p-0">
                    <p class="text-muted small px-3 pt-3">@lang('settings.domain-list-description')</p>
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
        </div>

        <div class="col-12" id="app-information">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-primary text-light border-0">
                    <h4 class="h5 m-0"><i class="bi bi-info-circle me-1"></i> @lang('settings.app-information')</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small">@lang('settings.app-information-description')</p>
                    <dl class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-0">
                        <div class="col">
                            <dt class="small text-muted fw-normal">Name <code class="small">APP_NAME</code></dt>
                            <dd class="mb-0 text-break">{{ config('app.name') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Main URL <code class="small">APP_URL</code></dt>
                            <dd class="mb-0 text-break">{{ config('app.url') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">QR Code Base URL <code class="small">QR_BASE_URL</code></dt>
                            <dd class="mb-0 text-break">{{ config('qr.url') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Timezone <code class="small">APP_TIMEZONE</code></dt>
                            <dd class="mb-0 text-break">{{ config('app.timezone') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Default Locale <code class="small">APP_DEFAULT_LOCALE</code></dt>
                            <dd class="mb-0 text-break">{{ config('app.locale') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Mail Host <code class="small">MAIL_HOST, MAIL_PORT</code></dt>
                            <dd class="mb-0 text-break">{{ config('mail.mailers.smtp.host') }}:{{ config('mail.mailers.smtp.port') }}</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Mail From <code class="small">MAIL_FROM_NAME, MAIL_FROM_ADDRESS</code></dt>
                            <dd class="mb-0 text-break">{{ config('mail.from.name') }} ({{ config('mail.from.address') }})</dd>
                        </div>
                        <div class="col">
                            <dt class="small text-muted fw-normal">Version <code class="small">BUILD_VERSION_BRANCH, BUILD_VERSION_COMMIT</code></dt>
                            <dd class="mb-0 text-break">{{ config('app.version.branch') }}-{{ config('app.version.commit') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
