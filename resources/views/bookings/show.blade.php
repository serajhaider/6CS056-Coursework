<x-layout title="Booking details"><section class="wrap narrow page stack">
<a href="{{ route('bookings') }}">← Bookings</a><div class="row"><h1>{{ $booking->reference }}</h1><span class="badge">{{ ucfirst($booking->status) }}</span></div>
<h2>{{ $booking->title }}</h2>
<p>{{ $booking->start->setTimezone('Asia/Kathmandu')->format('l, j F Y · g:i a') }} – {{ $booking->end->setTimezone('Asia/Kathmandu')->format('g:i a') }} NPT</p>
<p>{{ $booking->meeting }}</p><p>{{ $booking->edits }} edits · NPR {{ number_format($booking->price) }}</p>
<div class="notice">{{ $booking->name }} · {{ $booking->phone }}<p>{{ $booking->note }}</p></div>
@include('bookings.actions')
@can('review',$booking)
@include('review')
@endcan
</section></x-layout>
