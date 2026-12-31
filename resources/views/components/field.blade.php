@props(['name','label','type'=>'text','value'=>''])
<label>{{ $label }}
@if($type==='textarea')
<textarea name="{{ $name }}" rows="4" {{ $attributes }} @error($name) aria-invalid="true" @enderror>{{ is_scalar(old($name,$value)) ? old($name,$value) : '' }}</textarea>
@else
<input name="{{ $name }}" type="{{ $type }}" @unless(in_array($type,['password','file'])||$name==='code') value="{{ is_scalar(old($name,$value)) ? old($name,$value) : '' }}" @endunless {{ $attributes }} @error($name) aria-invalid="true" @enderror>
@endif
@error($name)<small class="error" role="alert">{{ $message }}</small>@enderror</label>
