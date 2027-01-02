@props(['p'])
@if(!auth()->user()?->isStudio())
@auth
@php($saved=auth()->user()->favourites->contains($p))
<form method="post" data-save action="{{ url('saved/shoots/'.$p->id) }}">@csrf
<button class="circle heart" aria-label="Save {{ $p->title }}" aria-pressed="{{ $saved?'true':'false' }}"><x-icon name="saved"/></button>
</form>
@else
<a class="circle heart" aria-label="Sign in to save {{ $p->title }}" href="{{ url('login').'?shoot='.$p->id }}"><x-icon name="saved"/></a>
@endauth
@endif
