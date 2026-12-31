@forelse($slots as $s)
<label class="time-choice" data-date="{{ $s->start->setTimezone('Asia/Kathmandu')->toDateString() }}"><input type="radio" name="slot" value="{{ $s->id }}" @checked(old('slot',$draft['slot']??null)==$s->id)>
{{ $s->start->setTimezone('Asia/Kathmandu')->format('j M · g:i a') }} – {{ $s->start->addMinutes($p->duration)->setTimezone('Asia/Kathmandu')->format('g:i a') }}</label>
@empty<p>No times left on this date. Try a different day.</p>@endforelse
