@props(['place'])
<section class="stack">
    <div class="notice">
        <h2>Meet at {{ $place->name }}</h2>
        <p>{{ $place->address }} · {{ $place->city }}</p>
        <p>{{ $place->instructions }}</p>
        <small>Latitude {{ $place->latitude }}° · Longitude {{ $place->longitude }}°</small>
    </div>
    <x-location-map :place="$place" />
</section>
