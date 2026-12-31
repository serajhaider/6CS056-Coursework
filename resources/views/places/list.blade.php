<div class="stack" id="places">
@forelse($places as $item)
<a class="panel row" data-lat="{{ $item->latitude }}" data-lng="{{ $item->longitude }}" href="{{ route('places.show',$item) }}"><span>{{ $item->name }} · {{ $item->city }}</span><small>→</small></a>
@empty<p>No meeting points found.</p>@endforelse</div>
