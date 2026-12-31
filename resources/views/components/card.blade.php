@props(['p','featured'=>false])
<article class="{{ $featured?'feature':'card' }}">
<a href="{{ route('package',$p->slug) }}">
<img src="{{ $p->coverUrl() }}" alt="{{ $p->photos->first()?->alt ?? $p->title }}">
<div><h3>{{ $p->title }}</h3><span>{{ $p->location->name }}</span>
<p><strong>NPR {{ number_format($p->price) }}</strong>　·　{{ $p->length() }}</p></div>
@if($featured)<x-icon name="arrow"/>@endif
</a><x-heart :p="$p"/>
</article>
