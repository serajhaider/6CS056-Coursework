<x-layout title="Studio"><div class="wrap page stack">
<section class="studio-head"><div class="eyebrow">Photographer　/　Admin</div><h1>Hello, {{ auth()->user()->name }}</h1>{{ now('Asia/Kathmandu')->format('l, j F Y') }}</section>
<div class="split"><section class="stack"><h2>Booking requests</h2>
@forelse($bookings as $booking)<article class="panel stack"><div class="row"><a href="{{ url('bookings/'.$booking->id) }}">{{ $booking->reference }}</a><span class="badge">{{ ucfirst($booking->status) }}</span></div>
<h3>{{ $booking->name }}</h3><p>{{ $booking->title }} · NPR {{ number_format($booking->price) }}</p>
<p>{{ $booking->start->setTimezone('Asia/Kathmandu')->format('j M Y · g:i a') }} NPT</p>
@include('bookings.actions')</article>
@empty<p class="notice">No booking requests yet.</p>@endforelse
{{ $bookings->links() }}</section>
<section class="stack"><h2>Manage studio</h2>
@foreach($sections as $section)<a class="panel row" href="{{ route('records.index',$section) }}">{{ match($section){'slots'=>'Availability','walks'=>'Group photo walks','photos'=>'Portfolio photos',default=>ucfirst($section)} }} <span>→</span></a>@endforeach
<h2>Moderate reviews</h2>
@forelse($reviews as $review)
<form action="{{ url('reviews/'.$review->id.'/moderate') }}" method="post" class="panel stack">@csrf
<p>{{ $review->booking->title }} · ★ {{ $review->rating }}</p><p>{{ $review->comment }}</p><button name="published" value="{{ (int)!$review->published }}">{{ $review->published?'Hide':'Publish' }}</button></form>
@empty<p>No reviews yet.</p>@endforelse
{{ $reviews->links() }}</section></div></div></x-layout>
