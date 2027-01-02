@props(['item','savedPage'=>false])
@php
    $preview = $item->packages->first();
    $known = match (true) {
        Str::contains($item->name, 'Pashupati', ignoreCase: true) => 'pashupati',
        Str::contains($item->name, 'Patan Durbar', ignoreCase: true) => 'patan',
        Str::contains($item->name, ['Phewa','Fewa Lake'], ignoreCase: true) => 'lake',
        Str::contains($item->name, 'Bhaktapur', ignoreCase: true) => 'bhaktapur',
        Str::contains($item->name, 'Nagarkot', ignoreCase: true) => 'hills',
        Str::contains($item->name, ['Swayambhu','Swoyambhu'], ignoreCase: true) => 'monkey',
        default => null
    };
    $cover = $preview?->photos->first();
    $image = $known && (!$cover || str_starts_with($cover->path, 'images/'))
        ? asset("images/framewalk/$known.webp") : $cover?->url();
@endphp
<article class="destination" data-place-row>
    <a href="{{ route('places.show',$item) }}" data-lat="{{ $item->latitude }}" data-lng="{{ $item->longitude }}">
        @if($image)
            <img loading="lazy" src="{{ $image }}" alt="">
        @else
            <div class="pin-pattern"><x-icon name="pin" /></div>
        @endif
        <div class="location-copy">
            <span><x-icon name="pin" />{{ $item->city }}</span>
            <h3>{{ $item->name }}</h3>
            @if($savedPage)
                <p>{{ $item->address }}</p>
                <strong>View map &amp; meeting details →</strong>
            @else
                <small>{{ $item->packages_count ? $item->packages_count.' '.Str::plural('shoot',$item->packages_count) : 'View meeting point' }}</small>
            @endif
        </div>
    </a>
    @can('customer')
        @php($kept = $savedPage || auth()->user()->savedLocations->contains($item))
        <form data-save="place" method="post" action="{{ route('save',['places',$item]) }}">
            @csrf
            <button class="circle heart" aria-label="Save {{ $item->name }}" aria-pressed="{{ $kept?'true':'false' }}"><x-icon name="saved" /></button>
        </form>
    @else
        <span class="destination-arrow"><x-icon name="arrow" /></span>
    @endcan
</article>
