<h2>{{ $packages->total() }} {{ Str::plural('shoot',$packages->total()) }}</h2>
<div class="cards">
    @forelse($packages as $p)
        <x-card :p="$p" />
    @empty
        <div class="panel text-center stack">
            <h3>No matching shoots</h3>
            <p>Try another date or a higher budget.</p>
            <a class="button" href="{{ route('explore') }}">Clear filters</a>
        </div>
    @endforelse
</div>
@if($packages->hasPages())
    <nav class="pager" aria-label="Browse shoots">
        @if($packages->previousPageUrl())
            <a href="{{ $packages->previousPageUrl() }}" class="pill">← Previous page</a>
        @endif
        <span data-range>Showing {{ $packages->firstItem() ?? 0 }}–{{ $packages->lastItem() ?? 0 }} of {{ $packages->total() }}</span>
        @if($packages->nextPageUrl())
            <a class="button" data-more href="{{ $packages->nextPageUrl() }}">Show more shoots ↓</a>
        @endif
    </nav>
@endif
