<x-layout :title="$p->title">
    <div class="wrap page split">
        <div>
            <div class="cover"><img id="main-image" src="{{ $p->coverUrl() }}" alt="{{ $p->photos->first()?->alt ?? $p->title }}"><a href="{{ route('explore') }}" class="circle" aria-label="Back to Explore"><x-icon name="back" /></a><x-heart :p="$p" /><span class="badge">{{ $p->category->name }}</span></div>
            @if($p->photos->count()>1)
            <div class="gallery">@foreach($p->photos as $photo)<a href="{{ $photo->url() }}"><img src="{{ $photo->url() }}" alt="{{ $photo->alt }}"></a>@endforeach</div>@endif
        </div>
        <section class="stack">
            <h1>{{ $p->title }}</h1>
            <a href="{{ route('places.show',[$p->location,'shoot'=>$p->id]) }}" class="inline"><x-icon name="pin" /> {{ $p->location->name }}</a>
            <div class="flex gap-3 items-center flex-wrap"><x-icon name="clock" /> {{ $p->length() }}　·　{{ $p->edits }} edits　·　{{ $p->reviews_count?'★ '.number_format($p->reviews_avg_rating,1).' ('.$p->reviews_count.')':'No reviews yet' }}</div>
            <div class="person"><img src="{{ asset('images/photographer.webp') }}" alt="">
                <div><strong>{{ $p->photographer->name }}</strong>
                    <p>Your photographer</p>
                </div>
            </div>
            <p>{{ $p->description }}</p>
            <details class="notice">
                <summary>Upcoming times · Nepal time</summary>
                <ul>@forelse($openings as $slot)<li>{{ $slot->local() }}</li>@empty<li>No openings yet. Check back soon.</li>@endforelse</ul>
            </details>
            <div class="row total"><span>Package total<br><strong>NPR {{ number_format($p->price) }}</strong></span>
                @can('studio')
                <a class="button" href="{{ route('records.edit',['packages',$p]) }}">Edit package</a>
                @else
                <a class="button" href="{{ route('book',$p->slug) }}">Check availability</a>
                @endcan
            </div>
            <x-meeting-point :place="$p->location" />
            @foreach($reviews as $review)<blockquote>★ {{ $review->rating }} · {{ $review->comment }}</blockquote>@endforeach
            {{ $reviews->links() }}
        </section>
    </div>
</x-layout>
