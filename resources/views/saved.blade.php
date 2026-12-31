<x-layout title="Saved">
    <section data-saved-page class="wrap page stack">
        <h1>Saved shoots</h1>
        <div class="cards">
            @forelse($packages as $p)<x-card :p="$p" featured />@empty<p>Keep your favourites here. Tap the heart on a shoot to save it.</p>@endforelse</div>
        {{ $packages->links() }}<a href="{{ route('explore') }}">Explore shoots →</a>
        <h2>Saved meeting points</h2>
        @forelse($places as $place)<div class="row"><a href="{{ url('places/'.$place->id) }}">{{ $place->name }}</a>
            <form method="post" action="{{ route('save',['places',$place]) }}">@csrf<button class="pill">Remove</button></form>
        </div>
        @empty<a href="{{ url('places') }}">Find a place →</a>@endforelse
    </section>
</x-layout>