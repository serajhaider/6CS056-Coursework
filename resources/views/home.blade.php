<x-layout>
    <section class="hero" style="--portrait:url('{{ asset('images/portrait.webp') }}')">
        <div class="wrap">
            <div class="eyebrow"><x-icon name="pin" /> Kathmandu, Nepal</div>
            <h1>Your story,<br>in Nepal.</h1>
            <a class="pill" href="{{ route('explore') }}">Explore shoots <x-icon name="arrow" /></a>
            <form action="{{ route('explore') }}" data-search><x-search /></form>
        </div>
    </section>
    <div class="wrap home-sections">
        <section>
            <div class="row">
                <h2>Shoot styles</h2><a href="{{ route('explore') }}">See all →</a>
            </div><x-styles :styles="$styles" />
        </section>
        @if($featured)
        <section>
            <div class="row">
                <h2>Featured shoot</h2><a href="{{ route('explore') }}">View all →</a>
            </div>
            <x-card :p="$featured" featured />
        </section>
        @endif
    </div>
</x-layout>