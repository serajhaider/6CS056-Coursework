<x-layout title="Review request"><div class="wrap narrow page stack">
<div class="row"><h1>Review request</h1><a href="{{ route('book',$p->slug) }}">Edit</a></div>
<x-card :p="$p" featured/>
<h2>Shoot details</h2><p>{{ $quote['meeting'] }}</p><p>{{ $slot->local() }} NPT · {{ $p->edits }} edits</p>
<h2>Contact details</h2><p>{{ $data['name'] }} · {{ $data['phone'] }}</p><p>{{ $data['note']??'' }}</p>
<div class="row"><strong>Total</strong><strong>NPR {{ number_format($p->price) }}</strong></div>
<p class="notice">Your photographer will confirm the time. There is no charge when you send a request.</p>
<form method="post" data-submit action="{{ route('book.store',$p->slug) }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><button>Send booking request</button><p role="status"></p></form>
<form method="post" action="{{ route('book.discard',$p->slug) }}">@csrf<button class="link">Cancel request</button></form>
</div></x-layout>
