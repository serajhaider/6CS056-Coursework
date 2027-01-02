<x-layout title="Request a shoot"><div class="wrap page stack">
<div class="row"><h1>Request a shoot</h1><form method="post" action="{{ route('book.discard',$p->slug) }}">@csrf<button class="link">Cancel</button></form></div>
<div class="split">
<div class="stack"><x-card :p="$p" featured/><p>{{ $p->edits }} edited photographs · All times shown in Nepal time.</p>
<x-meeting-point :place="$p->location" />
<a href="{{ route('places.show',[$p->location,'shoot'=>$p->id]) }}">View meeting point and nearby places →</a></div>
@if($dates->isEmpty())
<div class="stack"><h2>No openings yet</h2><a class="button" href="{{ route('explore') }}">Try another shoot</a></div>
@else
<form class="stack" id="booking-form" data-url="{{ route('slots',$p->slug) }}" method="post" action="{{ route('book.review',$p->slug) }}">@csrf
<h2>Shoot details</h2>
<label>Date<select name="date"><option value="">Choose a date</option>
@foreach($dates as $date)<option value="{{ $date }}" @selected(old('date',$draft['date']??null)===$date)>{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</option>@endforeach
</select>@error('date')<small class="error">{{ $message }}</small>@enderror</label>
<fieldset><legend>Time slot · Nepal time</legend>
<div id="times" aria-live="polite">@include('bookings.times')</div>
@error('slot')<p class="error" role="alert">{{ $message }}</p>@enderror</fieldset>
<h2>Contact details</h2>
<x-field name="name" label="Full name" :value="$draft['name']??auth()->user()->name" autocomplete="name"/>
<x-field name="phone" type="tel" label="Mobile number" :value="$draft['phone']??auth()->user()->phone" autocomplete="tel"/>
<details @if(old('note',$draft['note']??null)||$errors->has('note')) open @endif><summary>Add a note (optional)</summary>
<x-field type="textarea" name="note" label="What would you like us to capture?" :value="$draft['note']??''"/></details>
<button>Review request</button></form>
@endif</div></div></x-layout>
