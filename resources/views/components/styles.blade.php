@props(['styles'])
<div class="styles">
@foreach($styles as $style)
@if($sample=$style->packages->first())
<a href="{{ route('explore',['category'=>$style->id]) }}"><img src="{{ $sample->coverUrl() }}" alt=""><span>{{ $style->label() }}</span></a>
@endif
@endforeach
</div>
