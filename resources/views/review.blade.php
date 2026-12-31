@php($review=$booking->review)
<h2>Your review</h2>
@if($review)<p>{{ $review->published?'Published':'Awaiting moderation' }}</p>@endif
<form class="stack" action="{{ $review?route('reviews.update',$review):route('reviews.store',$booking) }}" method="post">@csrf
@if($review)@method('patch')@endif
<x-select name="rating" label="Rating out of five" :options="[1=>1,2=>2,3=>3,4=>4,5=>5]" :value="$review?->rating"/>
<x-field name="comment" label="Public comment" maxlength="500" type="textarea" :value="$review?->comment" required/>
<button>{{ $review?'Update review':'Send review' }}</button>
</form>
@if($review)<form action="{{ route('reviews.destroy',$review) }}" method="post">@csrf @method('delete')<button class="danger">Delete review</button></form>@endif
