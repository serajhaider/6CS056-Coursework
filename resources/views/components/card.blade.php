@props(['p','featured'=>false])
<article class="{{ $featured?'feature':'card' }}">
    <a href="{{ route('package',$p->slug) }}">
        <img loading="lazy" src="{{ $p->coverUrl() }}" alt="{{ $p->photos->first()?->alt ?? $p->title }}">
        <div class="shoot-copy">
            <h3>{{ $p->title }}</h3>
            <span class="shoot-location"><x-icon name="pin" />{{ $p->location->name }}</span>
            <p><strong>NPR {{ number_format($p->price) }}</strong><span class="shoot-time"><x-icon name="clock" />{{ $p->length() }}</span></p>
        </div>
        @if($featured)<x-icon name="arrow" />@endif
    </a>
    <x-heart :p="$p" />
</article>
