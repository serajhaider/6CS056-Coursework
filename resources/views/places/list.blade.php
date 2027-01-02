<div class="destination-grid" id="places">
    @forelse($places as $item)
        <x-place-card :item="$item" />
    @empty
        <p class="notice">No meeting points found. Try a different spelling or search by city.</p>
    @endforelse
</div>
