<h2>{{ $packages->total() }} {{ Str::plural('shoot',$packages->total()) }}</h2>
<div class="cards">
    @forelse($packages as $p)<x-card :p="$p" />
    @empty<div class="panel text-center stack">
        <h3>No matching shoots</h3>
        <p>Try another date or a higher budget.</p><a class="button" href="{{ route('explore') }}">Clear filters</a>
    </div>@endforelse
</div>
<div class="mt-5">{{ $packages->links() }}</div>