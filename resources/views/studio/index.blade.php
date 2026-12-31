<x-layout :title="ucfirst($section)"><div class="wrap page stack">
<a href="{{ route('studio') }}">← Studio</a>
<div class="row"><h1>{{ ucfirst($section) }}</h1><a class="button" href="{{ route('records.create',$section) }}">Add {{ Str::singular($section) }}</a></div>
<div class="cards">@forelse($records as $row)
<a class="panel row" href="{{ route('records.show',[$section,$row]) }}">
@if($section==='photos')<img class="w-24 h-24 object-cover rounded-xl" src="{{ $row->url() }}" alt="{{ $row->alt }}">@endif
<span>{{ match($section){'photos'=>$row->package->title.' · '.$row->alt,'slots'=>$row->local().' · '.($row->bookings->first()?->status??$row->status),'walks'=>$row->title.' · '.$row->status,'packages'=>$row->title.' · '.($row->active?'Active':'Hidden'),default=>$row->name} }}</span> →</a>
@empty<p>No records yet.</p>@endforelse</div>{{ $records->links() }}</div></x-layout>
