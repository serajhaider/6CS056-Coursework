<x-layout title="My bookings"><div class="wrap page stack"><h1>My bookings</h1><div class="cards">
@forelse($bookings as $booking)
<a class="panel stack" href="{{ route('bookings.show',$booking) }}">
<img class="rounded-xl w-full h-40 object-cover" src="{{ $booking->package->coverUrl() }}" alt="">
<h3>{{ $booking->title }}</h3><p>{{ $booking->start->setTimezone('Asia/Kathmandu')->format('D, j M Y · g:i a') }} NPT</p><div class="row">{{ $booking->reference }} <span class="badge">{{ ucfirst($booking->status) }}</span></div></a>
@empty<div class="stack"><h2>No bookings yet</h2><p>Your requests and confirmed shoots will appear here.</p></div>@endforelse
</div>{{ $bookings->links() }}<a href="{{ route('explore') }}">Explore more shoots →</a>
<h2>Group walks</h2>
@forelse($registrations as $registration)
@include('walk',['walk'=>$registration->walk,'registered'=>true])
@empty<p>No walk registrations yet.</p>@endforelse
</div></x-layout>
