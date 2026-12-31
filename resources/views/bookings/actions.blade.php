<form class="flex gap-3" method="post" action="{{ route('bookings.decide',$booking) }}">@csrf @method('patch')
@can('studio')
@if($booking->status==='pending')
<button class="pill" name="decision" value="declined">Decline</button>
@if($booking->start->isFuture())<button name="decision" value="approved">Approve</button>@endif
@elseif($booking->status==='approved'&&$booking->end->isPast())<button name="decision" value="completed">Mark completed</button>@endif
@else
@if($booking->held()&&$booking->start->isFuture())<button class="danger" name="decision" value="cancelled">Cancel booking</button>@endif
@endcan</form>
