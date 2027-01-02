<x-layout>
    <section class="hero" style="--portrait:url('{{ asset('images/framewalk/hero.webp') }}')">
        <div class="wrap">
            <div class="eyebrow"><x-icon name="pin" /> Kathmandu, Nepal</div>
            <h1>Your story,<br><em>in Nepal.</em></h1>
            <p>Book a photographer for your wedding, a portrait or a walk through Nepal’s historic streets.</p>
            <form action="{{ route('explore') }}" data-search><x-search hero /></form>
        </div>
    </section>
    <div class="wrap journal">
        @if($destinations->isNotEmpty())
            <section aria-labelledby="destinations">
                <div class="section-heading">
                    <h2 id="destinations">Explore by location</h2>
                    <a href="{{ route('places.index') }}">All locations <x-icon name="arrow" /></a>
                </div>
                <div class="destination-grid" id="home-places">
                    @foreach($destinations as $item)
                        <x-place-card :item="$item" />
                    @endforeach
                </div>
                @if($destinations->count()>4)
                    <button class="pill more-places" type="button" aria-controls="home-places" aria-expanded="false" hidden>Show more locations ↓</button>
                @endif
            </section>
        @endif
        @if($shoots->isNotEmpty())
            <section class="grid-view">
                <div class="section-heading"><h2>Featured shoots</h2><a href="{{ route('explore') }}">All shoots <x-icon name="arrow" /></a></div>
                <div class="cards">
                    @foreach($shoots as $p)<x-card :p="$p" />@endforeach
                </div>
            </section>
        @endif
        <section class="field-note">
            <img src="{{ asset('images/framewalk/lake.webp') }}" loading="lazy" alt="Colourful rowboats on Phewa Lake">
            <div>
                <span class="eyebrow">Location guide</span>
                <h2>Where to take your next photo</h2>
                <p>Frame a hillside at first light or follow the colours of the boats on Phewa Lake. Browse six ideas for your next outing.</p>
                <a class="pill" href="{{ route('places.index') }}#guide">Read the photo guide <x-icon name="arrow" /></a>
            </div>
        </section>
        @if($styles->contains(fn ($style) => $style->packages->isNotEmpty()))
            <section class="browse">
                <div class="section-heading"><h2>Choose a shoot style</h2></div>
                <x-styles :styles="$styles" />
            </section>
        @endif
        @if($walks->isNotEmpty())
            <section>
                <div class="section-heading"><h2>Upcoming photo walks</h2><a href="{{ route('explore') }}#walks">All walks <x-icon name="arrow" /></a></div>
                @foreach($walks as $walk)@include('walk')@endforeach
            </section>
        @endif
        <x-steps />
    </div>
</x-layout>
