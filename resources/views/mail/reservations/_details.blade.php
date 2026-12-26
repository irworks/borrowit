<x-mail::table>
| | |
|:--|:--|
| @lang('mail.reservation-number') | #{{ $reservation->id }} |
| @lang('reservation.user') | {{ $reservation->user->name }} ({{ $reservation->user->email }}) |
| @lang('reservation.organisation') | {{ $reservation->organisation->name ?? __('general.none') }} |
| @lang('reservation.from') | {{ $reservation->from->format('d.m.Y H:i') }} |
| @lang('reservation.to') | {{ $reservation->to->format('d.m.Y H:i') }} |
</x-mail::table>

**@lang('reservation.item-list')**

@foreach($reservation->reservationItemStacks as $reservationItemStack)
- {{ $reservationItemStack->quantity }} × {{ $reservationItemStack->itemStack->name }}
@endforeach
