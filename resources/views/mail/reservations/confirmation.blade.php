<x-mail::message>
# @lang('mail.reservation-confirmation-title')

@lang('mail.greeting', ['name' => $reservation->user->name])

@lang('mail.reservation-confirmation-text')

@include('mail.reservations._details', ['reservation' => $reservation])

@if(!empty($openingHours))
**@lang('reservation.opening-hours')**

@foreach($openingHours as $line)
- {{ $line }}
@endforeach
@endif

<x-mail::button :url="route('user.booking.index')">
@lang('mail.reservation-confirmation-button')
</x-mail::button>

@lang('mail.regards')<br>
{{ config('app.name') }}
</x-mail::message>
