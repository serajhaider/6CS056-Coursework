<x-layout title="Photography locations">
    <div class="wrap journal inner-journal">
        <section>
            <div class="section-heading">
                <h1>Photography locations</h1>
                <a href="#guide">Photo guide ↓</a>
            </div>
            <div class="place-tools">
                <form action="{{ route('places.index') }}" class="search">
                    <button aria-label="Search for a place"><x-icon name="search" /></button>
                    <input name="q" type="search" maxlength="100" value="{{ request('q') }}" aria-label="City or meeting point" placeholder="City or meeting point">
                    <button class="search-submit" type="submit">Search</button>
                </form>
                <button type="button" id="nearby" class="pill" hidden><x-icon name="pin" /> Use my location</button>
                @if(request()->filled('q'))<a href="{{ route('places.index') }}">Clear search</a>@endif
            </div>
            <div role="status" id="distance-status">Distances are calculated on your device.</div>
            @include('places.list')
        </section>
        <x-guide :by-name="$places->keyBy(fn ($item) => Str::lower($item->name))" />
    </div>
</x-layout>
