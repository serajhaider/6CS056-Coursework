<x-layout title="Location and weather"><div class="wrap page stack">
<a href="{{ route('places.index') }}">← All meeting points</a>
<div class="split"><section class="stack">
<div id="map" data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}" aria-label="Map of {{ $place->name }}"></div>
<p id="map-status" role="status">Meeting details are available below.</p>
<h1>{{ $place->name }}</h1><p>{{ $place->address }}, {{ $place->city }}</p>
<p>{{ $place->instructions }} Check local restrictions and ask permission before taking photos.</p>
<p>Latitude {{ $place->latitude }}° · Longitude {{ $place->longitude }}°</p>
<small>Powered by <a href="https://www.geoapify.com/">Geoapify</a> · OpenFreeMap · OpenMapTiles · © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a> · GeoNames · OpenAddresses</small>
@can('customer')
<form action="{{ route('save',['places',$place]) }}" method="post">@csrf<button class="pill">{{ auth()->user()->savedLocations->contains($place)?'Remove from saved':'Save meeting point' }}</button></form>
@endcan
</section><section class="stack">
<form class="panel stack" id="weather" action="{{ route('places.forecast',$place) }}">
<h2>Light &amp; weather</h2><x-field type="date" name="date" label="Shoot date in Nepal" :value="now('Asia/Kathmandu')->toDateString()"/>
<button class="pill">Check forecast</button><div role="status"></div>
<a href="https://open-meteo.com/">Weather data by Open-Meteo</a></form>
@if($p)
<a href="{{ route('package',$p->slug) }}">{{ $p->title }} · NPR {{ number_format($p->price) }}</a>
@unless(auth()->user()?->isStudio())<a class="button" href="{{ route('book',$p->slug) }}">Check availability</a>@endunless
@endif
<a href="{{ route('explore',['location'=>$place->id]) }}">All shoots here →</a>
<h2>Other meeting points</h2>
@include('places.list',['places'=>$nearby])</section></div></div></x-layout>
