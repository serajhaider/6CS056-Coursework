<x-layout title="Saved">
    <div class="wrap journal inner-journal">
        <div data-saved-page class="collection">
            <div>
                <div class="eyebrow">Your shortlist</div>
                <h1>Saved</h1>
                <div class="jump-row">
                    <a href="#saved-shoots">Shoots <span data-count="shoots">{{ $packages->total() }}</span></a>
                    <a href="#saved-places">Meeting points <span data-count="places">{{ $places->count() }}</span></a>
                </div>
            </div>
            <section class="grid-view" id="saved-shoots">
                <div class="section-heading"><h2>Saved shoots</h2><a href="{{ route('explore') }}">Explore shoots <x-icon name="arrow" /></a></div>
                <div class="cards saved-items">
                    @foreach($packages as $p)<x-card :p="$p" />@endforeach
                </div>
                <div class="empty-panel" @if($packages->isNotEmpty()) hidden @endif>
                    <div>
                        <x-icon name="saved" />
                        <h3>Shortlist your favourite shoots</h3>
                        <p>Tap the heart on a shoot to keep it here. Compare prices and session lengths before you book.</p>
                        <a class="button" href="{{ route('explore') }}">Find a shoot <x-icon name="arrow" /></a>
                    </div>
                    <img loading="lazy" src="{{ asset('images/framewalk/hills.webp') }}" alt="Morning light across the hills of Nagarkot">
                </div>
                <div class="saved-pages">{{ $packages->links() }}</div>
            </section>
            <section id="saved-places">
                <div class="section-heading"><h2>Saved meeting points</h2><a href="{{ route('places.index') }}">Find a place <x-icon name="arrow" /></a></div>
                <div class="destination-grid saved-items">
                    @foreach($places as $item)<x-place-card :item="$item" saved-page />@endforeach
                </div>
                <div class="empty-panel compact-empty" @if($places->isNotEmpty()) hidden @endif>
                    <x-icon name="pin" />
                    <div>
                        <h3>Keep a meeting point handy</h3>
                        <p>Save a location to come back to its map, directions and available shoots.</p>
                    </div>
                    <a class="pill" href="{{ route('places.index') }}">Browse locations →</a>
                </div>
            </section>
        </div>
        @if($styles->contains(fn ($style) => $style->packages->isNotEmpty()))
            <section class="browse">
                <div class="section-heading"><h2>More styles to explore</h2></div>
                <x-styles :styles="$styles" />
            </section>
        @endif
    </div>
</x-layout>
