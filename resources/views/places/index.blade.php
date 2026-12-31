<x-layout title="Nearby places"><div class="wrap narrow page stack">
<h1>Nearby places</h1>
<form class="stack" action="{{ route('places.index') }}"><x-field name="q" label="City or meeting point" :value="request('q')" type="search"/><button>Search</button></form>
<button type="button" id="nearby" class="pill" hidden><x-icon name="pin"/> Use my location</button>
<div role="status" id="distance-status">Distances are calculated on your device.</div>
@include('places.list')</div></x-layout>
