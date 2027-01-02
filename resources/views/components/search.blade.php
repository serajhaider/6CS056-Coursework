@props(['hero'=>false])
<div class="search">
    @if($hero)<x-icon name="search" />@else<button aria-label="Search"><x-icon name="search" /></button>@endif
    <input name="q" type="search" placeholder="{{ $hero?'Place or shoot style':'Search by place or shoot type' }}" aria-label="Search by place or shoot type" value="{{ is_string(request('q'))?request('q'):'' }}" maxlength="100" autocomplete="off">
    @if($hero)<button type="submit" class="search-submit">Explore shoots <x-icon name="arrow" /></button>@endif
    <div class="suggestions" hidden></div>
</div>
