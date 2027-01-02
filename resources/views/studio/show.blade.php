<x-layout :title="ucfirst($section)"><div class="wrap page narrow stack">
<a href="{{ route('records.index',$section) }}">← All {{ $section }}</a>
<h1>{{ $row->name??$row->title??$row->alt??'Availability' }}</h1>
@if($section==='locations')<x-location-map :place="$row" />@endif
@if($section==='photos')<img src="{{ $row->url() }}" alt="{{ $row->alt }}" class="rounded-xl">@endif
<dl class="panel">@foreach($row->getFillable() as $field)
@if($field!=='path')
<div class="row"><dt>{{ Str::headline($field) }}</dt><dd>{{ match($field){'start','end'=>$row->$field->setTimezone('Asia/Kathmandu')->format('d M Y g:i a').' NPT','package_id'=>$row->package?->title??'All packages','category_id'=>$row->category->name,'location_id'=>$row->location->name,'cover','featured','active'=>$row->$field?'Yes':'No',default=>$row->$field} }}</dd></div>
@endif
@endforeach</dl>
@if($section==='packages'&&$row->active)<a href="{{ route('package',$row->slug) }}">View public package →</a>@endif
@if($section==='walks')<h2>Attendees</h2>@forelse($row->registrations()->with('user')->get() as $entry)<p>{{ $entry->user->name }}</p>@empty<p>No registrations.</p>@endforelse @endif
<a class="button" href="{{ route('records.edit',[$section,$row]) }}">Edit</a>
<details><summary>Delete {{ Str::singular($section) }}</summary><form action="{{ route('records.destroy',[$section,$row]) }}" method="post" class="stack panel">@csrf @method('delete') Permanently delete this record?<button class="danger">Yes, delete</button></form></details>
</div></x-layout>
