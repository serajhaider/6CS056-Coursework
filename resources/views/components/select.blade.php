@props(['name','label','options','value'=>null,'empty'=>null])
<label>{{ $label }}<select name="{{ $name }}" @required(!$empty)>
@if($empty)<option value="">{{ $empty }}</option>@endif
@foreach($options as $key=>$text)<option value="{{ $key }}" @selected(is_scalar(old($name,$value)) && (string)old($name,$value)===(string)$key)>{{ $text }}</option>@endforeach
</select>@error($name)<small class="error">{{ $message }}</small>@enderror</label>
