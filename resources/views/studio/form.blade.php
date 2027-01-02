<x-layout title="Manage studio"><div class="wrap narrow page stack">
<a href="{{ route('records.index',$section) }}">← All {{ $section }}</a>
<h1>{{ $row->exists?'Edit':'Add' }} {{ Str::singular($section) }}</h1>
<form class="stack" enctype="multipart/form-data" method="post" action="{{ $row->exists?route('records.update',[$section,$row]):route('records.store',$section) }}">@csrf
@if($row->exists)@method('put')@endif
@if($section==='locations')
<section class="notice stack" id="lookup" data-url="{{ route('geocode') }}">
<label>Find a Nepal landmark<input type="search" maxlength="120" placeholder="Enter at least 3 characters" autocomplete="off" aria-controls="suggestions" aria-describedby="lookup-status"></label>
<button type="button" class="pill">Search Nepal</button>
<div role="status" id="lookup-status"></div>
<div class="stack" id="suggestions"></div>
<small>Powered by <a href="https://www.geoapify.com/">Geoapify</a> · © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>. Confirm or correct the details below.</small></section>
@endif
@if(in_array($section,['categories','locations']))<x-field name="name" label="Name" :value="$row->name" required/>@endif
@if($section==='locations')
<x-field name="city" label="City" :value="$row->city" required/>
<x-field name="address" label="Address" :value="$row->address" required/>
<x-field name="instructions" label="Meeting instructions" type="textarea" :value="$row->instructions" required/>
@foreach(['latitude'=>90,'longitude'=>180] as $key=>$limit)
<x-field :name="$key" :label="ucfirst($key)" :value="$row->$key" type="number" step="any" :min="-$limit" :max="$limit" required/>
@endforeach
<x-location-map :place="$row" editable />
<input type="hidden" name="place_id" value="{{ old('place_id',$row->place_id) }}">
@endif
@if(in_array($section,['packages','walks']))
<x-field name="title" label="Title" :value="$row->title" required/>
<x-field name="description" label="Description" type="textarea" :value="$row->description" required/>
<x-select name="location_id" label="Meeting point" :options="$locations" :value="$row->location_id"/>
@endif
@if($section==='packages')
<x-select name="category_id" label="Shoot style" :options="$categories" :value="$row->category_id"/>
<x-field name="price" type="number" label="Price in NPR" :value="$row->price" min="1" required/>
<x-field name="duration" type="number" label="Duration in minutes" :value="$row->duration" min="1" required/>
<x-field name="edits" type="number" label="Edited photographs" :value="$row->edits" min="1" required/>
@endif
@if(in_array($section,['slots','photos']))
<x-select name="package_id" label="Package" :options="$packages" :empty="$section==='slots'?'All packages':null" :value="$row->package_id"/>
@endif
@if($section==='photos')
<section class="panel stack" id="camera">
<img alt="Portfolio preview" @if($row->exists) src="{{ $row->url() }}" @else hidden @endif>
<x-field name="image" type="file" label="JPEG, PNG or WebP · up to 5 MB" accept="image/jpeg,image/png,image/webp"/>
<video autoplay muted playsinline hidden></video>
<button type="button" data-open>Use camera</button>
<button type="button" data-snap hidden>Capture</button>
<button type="button" data-use hidden>Use photo</button>
<button type="button" data-close hidden>Close camera</button>
<p role="status"></p></section>
<x-field name="alt" label="Photo description" :value="$row->alt" required/>
<x-field type="number" name="position" label="Display order" :value="$row->position??0" min="0" required/>
@endif
@foreach(match($section){'photos'=>['cover'],'packages'=>['active','featured'],default=>[]} as $key)
<label><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key,$row->$key??($key==='active')))> {{ ucfirst($key) }}</label>
@endforeach
@if(in_array($section,['slots','walks']))
@foreach(['start','end'] as $key)
<x-field type="datetime-local" :name="$key" :label="ucfirst($key).' (Nepal time)'" :value="$row->$key?->setTimezone('Asia/Kathmandu')->format('Y-m-d\TH:i')" required/>
@endforeach
@if($section==='walks')<x-field name="capacity" type="number" label="Places" :value="$row->capacity" required/>@endif
<x-select name="status" label="Status" :options="$section==='slots'?['open'=>'Open','blocked'=>'Blocked']:['draft'=>'Draft','published'=>'Published','cancelled'=>'Cancelled']" :value="$row->status"/>
@endif
<button>Save {{ Str::singular($section) }}</button>
<a href="{{ route('records.index',$section) }}">Cancel</a>
</form></div></x-layout>
