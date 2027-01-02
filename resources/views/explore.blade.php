<x-layout title="Explore shoots">
    <div class="wrap page catalogue">
        <div class="section-heading">
            <h1>Explore shoots</h1><a href="{{ route('places.index') }}"><x-icon name="pin" /> Locations</a>
        </div>
        <form action="{{ route('explore') }}" data-search id="explore">
            <x-search />
            <div class="flex gap-2 flex-wrap items-start my-4">
                <details>
                    <summary class="pill"><x-icon name="filter" /> Filters</summary>
                    <div class="panel stack">
                        <label>Shoot style<select name="category">
                                <option value="">All styles</option>@foreach($styles as $s)<option value="{{ $s->id }}" @selected(request('category')==$s->id)>{{ $s->name }}</option>@endforeach
                            </select></label>
                        <label>Meeting point<select name="location">
                                <option value="">All places</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected(request('location')==$l->id)>{{ $l->name }}</option>@endforeach
                            </select></label>
                        <label>Date in Nepal<input type="date" name="date" value="{{ request('date') }}"></label>
                        <label>Maximum price in NPR<input type="number" min="1" name="budget" placeholder="Any price" value="{{ request('budget') }}"></label>
                        <button>Show shoots</button>
                    </div>
                </details>
                <select aria-label="Sort by" class="sort" name="sort">
                    <option value="">Sort by</option>
                    <option value="low" @selected(request('sort')==='low' )>Lowest price</option>
                    <option value="high" @selected(request('sort')==='high' )>Highest price</option>
                </select>
                <a class="link" href="{{ route('explore') }}">Clear filters</a>
                <noscript><button>Apply</button></noscript>
            </div>
        </form>
        <p id="filter-summary" class="mb-3 text-sm"></p><div class="browse" @if(array_filter($f)) hidden @endif>
            <h2>Explore by style</h2><x-styles :styles="$styles" />
        </div>
        <div class="row result-tools"><span id="progress" role="status"></span><button type="button" id="layout" class="link" hidden>Grid view</button></div>
        <div id="results" class="grid-view" aria-live="polite">@include('results')</div>
        <section id="walks">
            <h2>Group photo walks</h2>
            @forelse($walks as $walk)
            @include('walk')
            @empty<div class="walk-note"><x-icon name="explore" /><div><h3>No group walks scheduled yet</h3>
                <p>In the meantime, plan your own walk using our <a href="{{ route('places.index') }}#guide">photo guide →</a></p>
            </div></div>@endforelse
        </section>
    </div>
</x-layout>
