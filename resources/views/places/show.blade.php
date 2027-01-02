<x-layout :title="$place->name">
    <div class="wrap journal inner-journal">
        <section class="stack">
            <a href="{{ route('places.index') }}">← All meeting points</a>
            <h1>{{ $place->name }}</h1>
            <div class="split">
                <x-location-map :place="$place" />
                <div class="stack">
                    <div class="panel stack meeting">
                        <h2>Where to meet</h2>
                        <strong>{{ $place->address }} · {{ $place->city }}</strong>
                        <p>{{ $place->instructions }}</p>
                        <small>Latitude {{ $place->latitude }}° · Longitude {{ $place->longitude }}°</small>
                        <p>Check local restrictions and ask permission before taking photos.</p>
                    </div>
                    @can('customer')
                        @php($saved=auth()->user()->savedLocations->contains($place))
                        <form data-save="place" action="{{ route('save',['places',$place]) }}" method="post">@csrf
                            <button class="pill" aria-pressed="{{ $saved?'true':'false' }}">{{ $saved?'Remove from saved':'Save meeting point' }}</button>
                        </form>
                    @endcan
                    @if($p)
                        <a href="{{ route('package',$p->slug) }}">{{ $p->title }} · NPR {{ number_format($p->price) }}</a>
                        @unless(auth()->user()?->isStudio())
                            <a class="button" href="{{ route('book',$p->slug) }}">Check availability</a>
                        @endunless
                    @else
                        <p>No shoots are listed here yet. <a href="{{ route('explore') }}">Explore other shoots →</a></p>
                    @endif
                </div>
            </div>
        </section>
        @if($packages->count()>1)
            <section class="grid-view">
                <div class="section-heading"><h2>Shoots here</h2><a href="{{ route('explore',['location'=>$place->id]) }}">Filter shoots →</a></div>
                <div class="cards">@foreach($packages as $shoot)<x-card :p="$shoot" />@endforeach</div>
            </section>
        @endif
        @if($nearby->isNotEmpty())
            <section>
                <div class="section-heading"><h2>Other meeting points</h2><a href="{{ route('places.index') }}">All locations →</a></div>
                @include('places.list',['places'=>$nearby])
            </section>
        @endif
    </div>
</x-layout>
