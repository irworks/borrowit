<x-mail::message>
# @lang('mail.reservation-request-title')

@lang('mail.reservation-request-text', ['name' => $reservation->user->name])

@include('mail.reservations._details', ['reservation' => $reservation])

@if(!empty($reservation->notes))
**@lang('reservation.notes')**

{{ $reservation->notes }}
@endif

<x-mail::button :url="route('reservations.index')">
@lang('mail.reservation-request-button')
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
