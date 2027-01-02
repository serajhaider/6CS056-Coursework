<article class="panel stack mb-4">
<h3>{{ $walk->title }}</h3>
<p>{{ $walk->description }}</p>
<a href="{{ route('places.show',$walk->location) }}">{{ $walk->location->name }}</a>
<p>{{ $walk->start->setTimezone('Asia/Kathmandu')->format('D j M Y · g:i a') }} – {{ $walk->end->setTimezone('Asia/Kathmandu')->format('g:i a') }} NPT</p>
@if($registered??false)
<span class="badge">{{ $walk->status==='cancelled'?'Walk cancelled':'Registered' }}</span>
@if($walk->start->isFuture()&&$walk->status==='published')
<form data-walk="withdraw" method="post" action="{{ route('walks.withdraw',$walk) }}">@csrf @method('delete')<button class="pill">Withdraw</button></form>
@endif
@elseif(auth()->user()?->registrations->contains('photo_walk_id',$walk->id))
<a href="{{ route('bookings') }}">View registration</a>
@elseif($walk->registrations_count>=$walk->capacity)
<p>Fully booked</p>
@else
<p data-remaining>{{ $walk->capacity-$walk->registrations_count }} places left</p>
@guest<a href="{{ route('login') }}">Sign in to register</a>@endguest
@can('customer')<form data-walk="join" action="{{ route('walks.register',$walk) }}" method="post">@csrf<button>Join walk</button></form>@endcan
@endif<p role="status" hidden></p>
</article>
